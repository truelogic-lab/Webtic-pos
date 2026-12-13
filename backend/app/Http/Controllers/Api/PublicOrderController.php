<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantTable;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicOrderController extends Controller
{
    private function resolveQr(string $token): ?array
    {
        $table = RestaurantTable::where('order_token', $token)->first();

        if ($table) {
            return [
                'table' => $table,
                'settings' => Setting::first(),
            ];
        }

        $settings = Setting::first();

        if (
            !$settings ||
            empty($settings->public_order_token) ||
            !hash_equals($settings->public_order_token, $token)
        ) {
            return null;
        }

        return [
            'table' => null,
            'settings' => $settings,
        ];
    }

    public function show(string $token)
    {
        $context = $this->resolveQr($token);

        if (!$context || !$context['settings']) {
            return response()->json([
                'message' => 'This ordering QR code is invalid or unavailable.',
            ], 404);
        }

        $menu = MenuItem::with('category')
            ->where('is_available', true)
            ->where('quantity', '>', 0)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->details,
                    'price' => $item->price,
                    'image_url' => $item->image_url,
                    'category' => $item->category?->name,
                ];
            });

        return response()->json([
            'restaurant' => [
                'name' => $context['settings']->company_name,
                'logo_url' => $context['settings']->logo_url,
                'phone' => $context['settings']->phone,
                'address' => $context['settings']->address,
                'tax_rate' => (float) ($context['settings']->tax_rate ?? 0),
                'tax_inclusive' => (bool) ($context['settings']->tax_inclusive ?? true),
            ],
            'table' => $context['table']?->name,
            'menu' => $menu,
        ]);
    }

    public function store(Request $request, string $token)
    {
        $context = $this->resolveQr($token);

        if (!$context || !$context['settings']) {
            return response()->json([
                'message' => 'This ordering QR code is invalid or unavailable.',
            ], 404);
        }

        $clientKey = $request->header('Idempotency-Key');

        if (
            !is_string($clientKey) ||
            !preg_match('/^[A-Za-z0-9._:-]{16,100}$/', $clientKey)
        ) {
            return response()->json([
                'message' => 'A valid Idempotency-Key header is required.',
            ], 422);
        }

        $idempotencyKey = hash('sha256', $token . '|' . $clientKey);

        $existingOrder = Order::where('idempotency_key', $idempotencyKey)
            ->with('items.menuItem')
            ->first();

        if ($existingOrder) {
            return response()->json([
                'message' => 'This order was already received.',
                'reference' => $existingOrder->reference,
                'customer_name' => $existingOrder->customer_name,
                'table' => $existingOrder->table_number,
                'total' => $existingOrder->total,
            ], 200);
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|min:2|max:120',
            'items' => 'required|array|min:1|max:30',
            'items.*.menu_item_id' => 'required|integer|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:50',
        ]);

        try {
            return DB::transaction(function () use (
                $validated,
                $context,
                $request,
                $idempotencyKey
            ) {
                $productIds = collect($validated['items'])
                    ->pluck('menu_item_id');

                $products = MenuItem::whereIn('id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $subtotal = 0;
                $itemsToSave = [];

                foreach ($validated['items'] as $item) {
                    $product = $products->get($item['menu_item_id']);

                    if (!$product || !$product->is_available) {
                        return response()->json([
                            'message' => 'One of the selected items is unavailable.',
                        ], 422);
                    }

                    if ($product->quantity < $item['quantity']) {
                        return response()->json([
                            'message' => "Not enough stock for {$product->name}.",
                        ], 422);
                    }

                    $price = (float) $product->price;
                    $quantity = (int) $item['quantity'];

                    $subtotal += $price * $quantity;

                    $itemsToSave[] = [
                        'menu_item_id' => $product->id,
                        'quantity' => $quantity,
                        'price' => $price,
                        'unit_cost' => (float) $product->buying_price,
                    ];
                }

                $settings = $context['settings'];
                $taxRate = (float) ($settings->tax_rate ?? 0);
                $taxInclusive = (bool) ($settings->tax_inclusive ?? true);

                if ($taxInclusive) {
                    $tax = $taxRate > 0
                        ? round($subtotal * ($taxRate / (100 + $taxRate)), 2)
                        : 0;

                    $total = $subtotal;
                } else {
                    $tax = round($subtotal * ($taxRate / 100), 2);
                    $total = $subtotal + $tax;
                }

                $order = Order::create([
                    'reference' => 'QR-' . strtoupper(Str::random(10)),
                    'idempotency_key' => $idempotencyKey,
                    'user_id' => null,
                    'customer_name' => trim($validated['customer_name']),
                    'order_source' => 'qr',
                    'customer_order_status' => 'pending',
                    'register_id' => null,
                    'table_number' => $context['table']?->name,
                    'subtotal' => $subtotal,
                    'discount' => 0,
                    'tax' => $tax,
                    'tax_rate' => $taxRate,
                    'tax_inclusive' => $taxInclusive,
                    'total' => $total,
                    'payment_method' => 'cash',
                    'cash_received' => 0,
                    'change_amount' => 0,
                    'paid_at' => null,
                    'ip_address' => $request->ip(),
                    'status' => 'held',
                    'kitchen_status' => 'held',
                ]);

                foreach ($itemsToSave as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'menu_item_id' => $item['menu_item_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'unit_cost' => $item['unit_cost'],
                    ]);
                }

                return response()->json([
                    'message' => 'Your order has been sent to the restaurant.',
                    'reference' => $order->reference,
                    'customer_name' => $order->customer_name,
                    'table' => $order->table_number,
                    'total' => $order->total,
                ], 201);
            });
        } catch (QueryException $exception) {
            $existingOrder = Order::where('idempotency_key', $idempotencyKey)
                ->first();

            if (!$existingOrder) {
                throw $exception;
            }

            return response()->json([
                'message' => 'This order was already received.',
                'reference' => $existingOrder->reference,
                'customer_name' => $existingOrder->customer_name,
                'table' => $existingOrder->table_number,
                'total' => $existingOrder->total,
            ], 200);
        }
    }

}
