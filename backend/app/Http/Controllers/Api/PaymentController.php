<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\AuditLog;
use App\Services\Accounting\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->query(
            'start_date',
            now()->startOfMonth()->toDateString()
        );

        $endDate = $request->query(
            'end_date',
            now()->toDateString()
        );

        $payments = Order::with('user')
            ->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'reference' => $order->reference,
                    'date' => $order->created_at,
                    'cashier' => $order->user->name ?? 'Admin',
                    'method' => $order->payment_method,
                    'mpesa_number' => $order->mpesa_number,
                    'amount' => (float) $order->total,
                    'status' => $order->status,
                ];
            });

        $totalCash = $payments->where('method', 'cash')->sum('amount');
        $totalMpesa = $payments->where('method', 'mpesa')->sum('amount');
        $totalAll = $payments->sum('amount');

        return response()->json([
            'period' => [
                'start' => $startDate,
                'end' => $endDate,
            ],
            'summary' => [
                'total_cash' => $totalCash,
                'total_mpesa' => $totalMpesa,
                'total_all' => $totalAll,
            ],
            'payments' => $payments,
        ]);
    }

    public function verify(
        Request $request,
        $orderId,
        JournalService $journalService
    ) {
        return DB::transaction(function () use (
            $request,
            $orderId,
            $journalService
        ) {
            $order = Order::with('items.menuItem')
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if (!$order) {
                return response()->json([
                    'message' => 'Order not found.',
                ], 404);
            }

            if ($order->status !== 'completed') {
                return response()->json([
                    'message' => 'Only completed orders can be verified.',
                ], 422);
            }

            if ($order->payment_method !== 'mpesa') {
                return response()->json([
                    'message' => 'Not an M-Pesa order.',
                ], 422);
            }

            if ($order->paid_at !== null) {
                return response()->json([
                    'message' => 'Order already verified.',
                ], 422);
            }

            // Normal POS orders already deduct stock during order creation.
            // QR orders defer stock deduction until M-Pesa is verified.
            if ($order->order_source === 'qr') {
                $items = $order->items()
                    ->orderBy('menu_item_id')
                    ->lockForUpdate()
                    ->get();

                if ($items->isEmpty()) {
                    throw ValidationException::withMessages([
                        'order' => 'This QR order has no items.',
                    ]);
                }

                $productIds = $items->pluck('menu_item_id')
                    ->unique()
                    ->sort()
                    ->values();

                $products = \App\Models\MenuItem::whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($items as $item) {
                    $product = $products->get($item->menu_item_id);

                    if (!$product || !$product->is_available) {
                        throw ValidationException::withMessages([
                            'availability' => 'A product in this QR order is no longer available. Resolve the order before verifying payment.',
                        ]);
                    }

                    if ($product->quantity < $item->quantity) {
                        throw ValidationException::withMessages([
                            'stock' => 'Insufficient stock for '
                                . ($product->name ?? 'a product in this QR order')
                                . '. Resolve the stock shortage before verifying payment.',
                        ]);
                    }
                }

                // This runs in the same transaction as the journal posting.
                foreach ($items as $item) {
                    \App\Models\MenuItem::whereKey($item->menu_item_id)
                        ->decrement('quantity', $item->quantity);
                }
            }

            $mpesaAccount = DB::table('financial_accounts')
                ->where('account_type', 'mpesa')
                ->where('is_active', true)
                ->first();

            if (!$mpesaAccount) {
                throw ValidationException::withMessages([
                    'accounting' => 'Configure an active M-Pesa financial account before verifying payments.',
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
            $total = round((float) $order->total, 2);

            $revenue = $order->tax_inclusive
                ? round($discountedSubtotal - $tax, 2)
                : $discountedSubtotal;

            if ($revenue < 0 || $total <= 0) {
                throw ValidationException::withMessages([
                    'accounting' => 'The order contains invalid accounting amounts.',
                ]);
            }

            $lines = [
                [
                    'account_id' => $mpesaAccount->account_id,
                    'debit' => $total,
                    'credit' => 0,
                    'description' => 'M-Pesa received for ' . $order->reference,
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

            // Use the historical unit cost captured when the order was created.
            $costOfSales = 0;

            foreach ($order->items as $item) {
                $costOfSales +=
                    (float) $item->unit_cost
                    * (int) $item->quantity;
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
                'description' => 'M-Pesa sale ' . $order->reference,
                'source_type' => 'order',
                'source_id' => $order->id,
                'lines' => $lines,
            ], $request->user()->id);

            $order->update([
                'paid_at' => now(),
            ]);

            AuditLog::record(
                'payment.verified',
                "M-Pesa payment verified and posted for order {$order->reference}",
                $order
            );

            return response()->json([
                'message' => 'Payment verified and accounting entry posted.',
                'order_id' => $order->id,
            ]);
        });
    }
}
