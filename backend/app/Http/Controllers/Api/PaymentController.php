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

            $revenue = round(
                (float) $order->subtotal - (float) $order->discount,
                2
            );

            $tax = round((float) $order->tax, 2);
            $total = round((float) $order->total, 2);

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

            // Record cost of goods sold using the product cost available
            // at verification time. Historical cost snapshots are preferable.
            $costOfSales = 0;

            foreach ($order->items as $item) {
                if ($item->menuItem) {
                    $costOfSales +=
                        (float) $item->menuItem->buying_price
                        * (int) $item->quantity;
                }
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
