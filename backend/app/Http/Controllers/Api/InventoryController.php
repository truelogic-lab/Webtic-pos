<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index()
    {
        $items = MenuItem::with('category')->get();

        $inventoryData = $items->map(function ($item) {
            // 1. Calculate how many of this item sold in the last 30 days
            $soldLast30Days = OrderItem::where('menu_item_id', $item->id)
                ->whereHas('order', function($q) {
                    $q->where('created_at', '>=', now()->subDays(30))
                      ->where('status', 'completed')
                      ->whereNotNull('paid_at');
                })->sum('quantity');

            // 2. Calculate Average Daily Sales (Velocity)
            $dailyVelocity = $soldLast30Days / 30;

            // 3. Predict days until stock runs out
            $daysUntilEmpty = $dailyVelocity > 0 ? round($item->quantity / $dailyVelocity, 1) : 999;

            // 4. Determine stock status
            $status = 'Healthy';
            if ($item->quantity <= 0) {
                $status = 'Out of Stock';
            } elseif ($item->quantity <= 10 || $daysUntilEmpty <= 3) {
                $status = 'Low Stock';
            }

            return [
                'id' => $item->id,
                'name' => $item->name,
                'category' => $item->category->name ?? 'Uncategorized',
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'buying_price' => $item->buying_price,
                'stock_value' => $item->quantity * $item->buying_price,
                'daily_velocity' => round($dailyVelocity, 2),
                'days_until_empty' => $daysUntilEmpty,
                'status' => $status,
            ];
        });

        // Calculate overall totals
        $totalItems = $items->count();
        $totalStockValue = $inventoryData->sum('stock_value');
        $lowStockCount = $inventoryData->where('status', 'Low Stock')->count();
        $outOfStockCount = $inventoryData->where('status', 'Out of Stock')->count();

        return response()->json([
            'summary' => [
                'total_items' => $totalItems,
                'total_stock_value' => $totalStockValue,
                'low_stock' => $lowStockCount,
                'out_of_stock' => $outOfStockCount,
            ],
            'items' => $inventoryData->sortBy('quantity')->values()
        ]);
    }
}
