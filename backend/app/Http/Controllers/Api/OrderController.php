<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\MenuItem;
use App\Models\Register;
use App\Models\Setting;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        return Order::with('items.menuItem', 'user')->latest()->get();
    }

    public function held()
    {
        return Order::with('items.menuItem', 'user')
            ->where('status', 'held')
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'table_number' => 'nullable|string|max:50',
            'items' => 'required|array|min:1|max:50',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'discount' => 'nullable|numeric|min:0|max:10000',
            'payment_method' => 'nullable|in:cash,mpesa',
            'cash_received' => 'nullable|numeric|min:0|max:1000000',
            'mpesa_number' => 'nullable|string|max:20',
            'status' => 'nullable|in:completed,held',
        ]);

        $status = $validated['status'] ?? 'completed';
        $paymentMethod = $validated['payment_method'] ?? 'cash';
        $discount = (float) ($validated['discount'] ?? 0);

        $deviceId = $request->header('X-Device-ID', 'device-01');

        $register = Register::where('device_id', $deviceId)
            ->where('status', 'open')
            ->first();

        if (!$register && $status === 'completed') {
            return response()->json([
                'message' => 'No active shift. Please open register.'
            ], 422);
        }

        $settings = Setting::first();
        $taxRate = (float) ($settings->tax_rate ?? 16);

        return DB::transaction(function () use (
            $request,
            $validated,
            $taxRate,
            $register,
            $status,
            $discount,
            $paymentMethod
        ) {
            $productIds = collect($validated['items'])
                ->pluck('menu_item_id')
                ->unique();

            $products = MenuItem::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $itemsToSave = [];

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['menu_item_id']);

                if (!$product) {
                    return response()->json([
                        'message' => 'Product not found.'
                    ], 422);
                }

                if ($product->quantity < $item['quantity']) {
                    return response()->json([
                        'message' => "Insufficient stock for {$product->name}. Available: {$product->quantity}."
                    ], 422);
                }

                $serverPrice = (float) $product->price;
                $lineTotal = $serverPrice * $item['quantity'];

                $subtotal += $lineTotal;

                $itemsToSave[] = [
                    'menu_item_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $serverPrice,
                ];
            }

            if ($discount > $subtotal) {
                return response()->json([
                    'message' => 'Discount cannot be greater than subtotal.'
                ], 422);
            }

            $discountedSubtotal = $subtotal - $discount;
            $tax = round($discountedSubtotal * ($taxRate / 100), 2);
            $total = $discountedSubtotal + $tax;

            $cashReceived = 0;
            $changeAmount = 0;
            $paidAt = null;

            if ($status === 'completed') {
                if ($paymentMethod === 'cash') {
                    if (!isset($validated['cash_received']) || $validated['cash_received'] <= 0) {
                        return response()->json([
                            'message' => 'Cash amount required.'
                        ], 422);
                    }

                    if ($validated['cash_received'] < $total) {
                        return response()->json([
                            'message' => 'Insufficient cash. Total is KSh '
                                . number_format($total, 2)
                                . ', received KSh '
                                . number_format($validated['cash_received'], 2)
                        ], 422);
                    }

                    $cashReceived = (float) $validated['cash_received'];
                    $changeAmount = $cashReceived - $total;
                    $paidAt = now();
                } elseif ($paymentMethod === 'mpesa') {
                    if (empty($validated['mpesa_number'])) {
                        return response()->json([
                            'message' => 'M-Pesa number required.'
                        ], 422);
                    }

                    // M-Pesa is not physical cash.
                    // Leave unpaid until an authorized verification occurs.
                    $cashReceived = 0;
                    $changeAmount = 0;
                    $paidAt = null;
                }
            }

            $order = Order::create([
                'reference' => 'ORD-' . strtoupper(uniqid()),
                'user_id' => auth()->id(),
                'register_id' => $register ? $register->id : null,
                'table_number' => $validated['table_number'] ?? 'Takeaway',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'tax_rate' => $taxRate,
                'total' => $total,
                'payment_method' => $paymentMethod,
                'mpesa_number' => $validated['mpesa_number'] ?? null,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'paid_at' => $paidAt,
                'ip_address' => $request->ip(),
                'status' => $status,
                'kitchen_status' => $status === 'held' ? 'held' : 'pending',
            ]);

            foreach ($itemsToSave as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $item['menu_item_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);

                if ($status === 'completed') {
                    MenuItem::where('id', $item['menu_item_id'])
                        ->decrement('quantity', $item['quantity']);
                }
            }

            AuditLog::record(
                'order.created',
                "Order {$order->reference} created. Subtotal: {$subtotal}, Discount: {$discount}, Tax: {$tax}, Total: {$total}",
                $order,
                [],
                [
                    'total' => $total,
                    'payment_method' => $order->payment_method,
                    'paid_at' => $order->paid_at,
                ]
            );

            return response()->json(
                $order->load('items.menuItem'),
                201
            );
        });
    }

    public function resume($id)
    {
        $order = Order::find($id);

        if (!$order || $order->status !== 'held') {
            return response()->json([
                'message' => 'Order not found.'
            ], 404);
        }

        return response()->json($order->load('items.menuItem'));
    }

    public function cancelHeld($id)
    {
        $order = Order::find($id);

        if ($order && $order->status === 'held') {
            AuditLog::record(
                'order.cancelled',
                "Held order {$order->reference} cancelled",
                $order
            );

            $order->delete();
        }

        return response()->json([
            'message' => 'Held order cancelled'
        ]);
    }
}
