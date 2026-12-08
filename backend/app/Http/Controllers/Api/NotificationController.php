<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\ReadNotification;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = [];
        $readIds = ReadNotification::pluck('notification_id')->toArray();

        // 1. Recent Orders (Last 24 hours)
        $recentOrders = Order::where('created_at', '>=', now()->subDay())->latest()->take(10)->get();
        foreach ($recentOrders as $order) {
            $id = 'order-' . $order->id;
            $notifications[] = [
                'id' => $id,
                'title' => 'New Order Received',
                'message' => "Order {$order->reference} was processed for KSh " . number_format($order->total),
                'time' => $order->created_at->diffForHumans(),
                'type' => 'order',
                'color' => 'primary',
                'icon' => 'ri-shopping-bag-3-line',
                'read' => in_array($id, $readIds),
            ];
        }

        // 2. Low Stock Alerts
        $lowStock = MenuItem::where('quantity', '>', 0)->where('quantity', '<=', 10)->get();
        foreach ($lowStock as $item) {
            $id = 'stock-low-' . $item->id;
            $notifications[] = [
                'id' => $id,
                'title' => 'Low Stock Alert',
                'message' => "The item \"{$item->name}\" is running low. Only {$item->quantity} left.",
                'time' => 'Active',
                'type' => 'alert',
                'color' => 'warning',
                'icon' => 'ri-error-warning-line',
                'read' => in_array($id, $readIds),
            ];
        }

        // 3. Out of Stock Alerts
        $outOfStock = MenuItem::where('quantity', '<=', 0)->orWhere('is_available', false)->get();
        foreach ($outOfStock as $item) {
            $id = 'stock-out-' . $item->id;
            $notifications[] = [
                'id' => $id,
                'title' => 'Out of Stock',
                'message' => "The item \"{$item->name}\" is completely out of stock.",
                'time' => 'Active',
                'type' => 'alert',
                'color' => 'danger',
                'icon' => 'ri-close-circle-line',
                'read' => in_array($id, $readIds),
            ];
        }

        return response()->json($notifications);
    }

    public function markRead($id)
    {
        ReadNotification::firstOrCreate(['notification_id' => $id]);
        return response()->json(['message' => 'Marked as read']);
    }

    public function markAllRead()
    {
        $notifications = $this->index()->getData();
        foreach ($notifications as $notif) {
            ReadNotification::firstOrCreate(['notification_id' => $notif->id]);
        }
        return response()->json(['message' => 'All marked as read']);
    }
}
