<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $totalCash = $payments
            ->where('method', 'cash')
            ->sum('amount');

        $totalMpesa = $payments
            ->where('method', 'mpesa')
            ->sum('amount');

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

    public function verify(Request $request, $orderId)
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::whereKey($orderId)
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

            $order->update([
                'paid_at' => now(),
            ]);

            AuditLog::record(
                'payment.verified',
                "M-Pesa payment manually verified for order {$order->reference}",
                $order
            );

            return response()->json([
                'message' => 'Payment verified',
            ]);
        });
    }
}
