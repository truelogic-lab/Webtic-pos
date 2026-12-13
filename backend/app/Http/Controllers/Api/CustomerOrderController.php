<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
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
}
