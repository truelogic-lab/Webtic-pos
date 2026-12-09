<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class KitchenController extends Controller
{
    public function index()
    {
        // Get all orders that are paid but kitchen hasn't finished
        return Order::with('items.menuItem', 'user')
            ->where('status', 'completed')
            ->where('kitchen_status', 'pending')
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function markDone(Order $order)
    {
        $order->update(['kitchen_status' => 'completed']);
        return response()->json(['message' => 'Order marked as done']);
    }
}
