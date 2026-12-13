<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\Register;
use App\Models\AuditLog;
use App\Services\Accounting\JournalService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class CustomerOrderController extends Controller
{
    public function index()
    {
        return Order::with('items.menuItem')
            ->where('order_source', 'qr')
            ->where('customer_order_status', 'pending')
            ->orderBy('created_at')
            ->get();
    }

    public function accepted()
    {
        return Order::with('items.menuItem', 'user')
            ->where('order_source', 'qr')
            ->where('customer_order_status', 'accepted')
            ->where('status', 'held')
            ->whereNull('paid_at')
            ->orderBy('created_at')
            ->get();
    }

    public function showAccepted(Order $order)
    {
        if (
            $order->order_source !== 'qr' ||
            $order->customer_order_status !== 'accepted' ||
            $order->status !== 'held' ||
            $order->paid_at !== null
        ) {
            return response()->json([
                'message' => 'This accepted customer order is not available.',
            ], 404);
        }

        return response()->json(
            $order->load('items.menuItem', 'user')
        );
    }

    public function accept(Order $order)
    {
        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $order->order_source !== 'qr' ||
                $order->customer_order_status !== 'pending'
            ) {
                return response()->json([
                    'message' => 'This customer order is no longer awaiting review.',
                ], 409);
            }

            $order->update([
                'customer_order_status' => 'accepted',
                'kitchen_status' => 'pending',
            ]);

            return response()->json([
                'message' => 'Customer order accepted and sent to the kitchen.',
                'order' => $order->fresh()->load('items.menuItem'),
            ]);
        });
    }

    public function reject(Order $order)
    {
        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $order->order_source !== 'qr' ||
                $order->customer_order_status !== 'pending'
            ) {
                return response()->json([
                    'message' => 'This customer order is no longer awaiting review.',
                ], 409);
            }

            $order->update([
                'customer_order_status' => 'rejected',
                'status' => 'cancelled',
                'kitchen_status' => 'held',
            ]);

            return response()->json([
                'message' => 'Customer order rejected.',
            ]);
        });
    }

    public function checkout(
        Request $request,
        Order $order,
        JournalService $journalService
    ) {
        $validated = $request->validate([
            'payment_method' => 'required|in:cash,mpesa',
            'cash_received' => 'required_if:payment_method,cash|nullable|numeric|min:0',
            'mpesa_number' => [
                'required_if:payment_method,mpesa',
                'nullable',
                'string',
                'max:20',
                'regex:/^(?:\\+?254|0)?[17]\\d{8}$/',
            ],
        ]);

        return DB::transaction(function () use (
            $request,
            $order,
            $validated,
            $journalService
        ) {
            $order = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $order->order_source !== 'qr' ||
                $order->customer_order_status !== 'accepted' ||
                $order->status !== 'held' ||
                $order->paid_at !== null
            ) {
                return response()->json([
                    'message' => 'This QR order is not available for checkout.',
                ], 409);
            }

            $deviceId = $request->header('X-Device-ID', 'device-01');

            $register = Register::where('device_id', $deviceId)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if (!$register) {
                return response()->json([
                    'message' => 'No active shift. Please open the register.',
                ], 422);
            }

            $items = $order->items()
                ->orderBy('menu_item_id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'order' => 'This order has no items.',
                ]);
            }

            $productIds = $items->pluck('menu_item_id')->unique()->sort()->values();

            $products = MenuItem::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                $product = $products->get($item->menu_item_id);

                if (!$product || !$product->is_available) {
                    throw ValidationException::withMessages([
                        'availability' => 'One of the ordered products is no longer available. Please review the order.',
                    ]);
                }

                if ($product->quantity < $item->quantity) {
                    throw ValidationException::withMessages([
                        'stock' => 'Insufficient stock for '
                            . ($product->name ?? 'one of the ordered products')
                            . '. Please review the order.',
                    ]);
                }
            }

            $total = round((float) $order->total, 2);
            $paymentMethod = $validated['payment_method'];
            $cashReceived = 0;
            $changeAmount = 0;
            $paidAt = null;

            if ($paymentMethod === 'cash') {
                $cashReceived = round((float) $validated['cash_received'], 2);

                if ($cashReceived < $total) {
                    throw ValidationException::withMessages([
                        'cash_received' => 'Cash received is less than the order total.',
                    ]);
                }

                $changeAmount = round($cashReceived - $total, 2);
                $paidAt = now();
            }

            // Cash is paid immediately, so deduct stock now.
            // M-Pesa stock is deducted only after payment verification.
            if ($paymentMethod === 'cash') {
                foreach ($items as $item) {
                    MenuItem::whereKey($item->menu_item_id)
                        ->decrement('quantity', $item->quantity);
                }
            }

            $order->update([
                'user_id' => $request->user()->id,
                'register_id' => $register->id,
                'payment_method' => $paymentMethod,
                'mpesa_number' => $paymentMethod === 'mpesa'
                    ? $validated['mpesa_number']
                    : null,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'paid_at' => $paidAt,
                'status' => 'completed',
            ]);

            if ($paymentMethod === 'cash') {
                $cashAccount = DB::table('financial_accounts')
                    ->where('account_type', 'cash')
                    ->where('is_active', true)
                    ->first();

                if (!$cashAccount) {
                    throw ValidationException::withMessages([
                        'accounting' => 'Configure an active cash financial account before recording cash sales.',
                    ]);
                }

                $accounts = DB::table('chart_of_accounts')
                    ->whereIn('code', ['4100', '2140', '5100', '1150'])
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('code');

                foreach (['4100', '2140', '5100', '1150'] as $code) {
                    if (!$accounts->has($code)) {
                        throw ValidationException::withMessages([
                            'accounting' => "Required chart-of-account code {$code} is missing or inactive.",
                        ]);
                    }
                }

                $discountedSubtotal = round(
                    (float) $order->subtotal - (float) $order->discount,
                    2
                );

                $tax = round((float) $order->tax, 2);
                $revenue = $order->tax_inclusive
                    ? round($discountedSubtotal - $tax, 2)
                    : $discountedSubtotal;

                $lines = [
                    [
                        'account_id' => $cashAccount->account_id,
                        'debit' => $total,
                        'credit' => 0,
                        'description' => 'Cash received for ' . $order->reference,
                    ],
                    [
                        'account_id' => $accounts['4100']->id,
                        'debit' => 0,
                        'credit' => $revenue,
                        'description' => 'Sales revenue',
                    ],
                ];

                if ($tax > 0) {
                    $lines[] = [
                        'account_id' => $accounts['2140']->id,
                        'debit' => 0,
                        'credit' => $tax,
                        'description' => 'Tax collected',
                    ];
                }

                $costOfSales = 0;

                foreach ($items as $item) {
                    $costOfSales +=
                        (float) $item->unit_cost * (int) $item->quantity;
                }

                $costOfSales = round($costOfSales, 2);

                if ($costOfSales > 0) {
                    $lines[] = [
                        'account_id' => $accounts['5100']->id,
                        'debit' => $costOfSales,
                        'credit' => 0,
                        'description' => 'Cost of goods sold',
                    ];

                    $lines[] = [
                        'account_id' => $accounts['1150']->id,
                        'debit' => 0,
                        'credit' => $costOfSales,
                        'description' => 'Inventory issued',
                    ];
                }

                $journalService->post([
                    'entry_date' => now()->toDateString(),
                    'description' => 'Cash QR sale ' . $order->reference,
                    'source_type' => 'order',
                    'source_id' => $order->id,
                    'lines' => $lines,
                ], $request->user()->id);
            }

            AuditLog::record(
                'customer_order.checked_out',
                "QR order {$order->reference} checked out using {$paymentMethod}.",
                $order,
                [],
                [
                    'payment_method' => $paymentMethod,
                    'total' => $total,
                    'paid_at' => $paidAt,
                ]
            );

            return response()->json([
                'message' => $paymentMethod === 'cash'
                    ? 'QR order paid and recorded successfully.'
                    : 'QR order checked out. Awaiting M-Pesa verification.',
                'order' => $order->fresh()->load('items.menuItem'),
            ]);
        });
    }


}
