<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class KitchenController extends Controller
{
    public function index()
    {
        return Order::with('items.menuItem', 'user')
            ->where('kitchen_status', 'pending')
            ->where(function ($query) {
                $query->where('status', 'completed')
                    ->orWhere(function ($qrQuery) {
                        $qrQuery->where('order_source', 'qr')
                            ->where('customer_order_status', 'accepted')
                            ->where('status', 'held');
                    });
            })
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function markDone(Order $order)
    {
        if ($order->kitchen_status !== 'pending') {
            return response()->json([
                'message' => 'This order is no longer pending.',
            ], 409);
        }

        $order->update([
            'kitchen_status' => 'completed',
        ]);

        return response()->json([
            'message' => 'Order marked as done',
        ]);
    }
}
