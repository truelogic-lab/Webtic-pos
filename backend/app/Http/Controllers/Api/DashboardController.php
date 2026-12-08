<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $selectedDate = $request->query('date', now()->toDateString());
        $dateObj = Carbon::parse($selectedDate);

        // 1. Core KPIs
        $sales = Order::whereDate('created_at', $selectedDate)->sum('total');
        $orders = Order::whereDate('created_at', $selectedDate)->count();
        $expenses = Expense::whereDate('created_at', $selectedDate)->sum('amount');
        
        $cogs = OrderItem::whereHas('order', function($q) use ($selectedDate) {
            $q->whereDate('created_at', $selectedDate);
        })->join('menu_items', 'order_items.menu_item_id', '=', 'menu_items.id')
          ->sum(DB::raw('order_items.quantity * menu_items.buying_price'));

        $grossProfit = $sales - $cogs;
        $netProfit = $grossProfit - $expenses;
        $margin = $sales > 0 ? ($netProfit / $sales) * 100 : 0;

        // 2. Inventory Alerts
        $lowStock = MenuItem::where('quantity', '>', 0)->where('quantity', '<=', 10)->count();
        $outOfStock = MenuItem::where('quantity', '<=', 0)->orWhere('is_available', false)->count();

        // 3. Sales Trend (Full 7 Days including zero sales)
        $startDate = $dateObj->copy()->subDays(6)->startOfDay();
        $endDate = $dateObj->copy()->endOfDay();
        
        $rawTrend = Order::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(total) as amount')
        )->whereBetween('created_at', [$startDate, $endDate])
         ->groupBy('date')
         ->pluck('amount', 'date')
         ->toArray();

        $salesTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = $dateObj->copy()->subDays($i)->toDateString();
            $salesTrend[] = [
                'date' => $date,
                'amount' => isset($rawTrend[$date]) ? (float)$rawTrend[$date] : 0
            ];
        }

        // 4. Recent Orders
        $recentOrders = Order::with('items.menuItem', 'user')
            ->whereDate('created_at', $selectedDate)
            ->latest()->take(5)->get();

        // 5. Top Selling Items (with cost and profit)
        $topItemsRaw = OrderItem::whereHas('order', function($q) use ($selectedDate) {
            $q->whereDate('created_at', $selectedDate);
        })->select(
            'menu_item_id', 
            DB::raw('SUM(quantity) as total_qty'), 
            DB::raw('SUM(quantity * price) as revenue'),
            DB::raw('SUM(quantity * (SELECT buying_price FROM menu_items WHERE id = order_items.menu_item_id)) as total_cost')
        )
        ->groupBy('menu_item_id')
        ->orderByDesc('total_qty')
        ->take(5)
        ->with('menuItem')
        ->get();

        return response()->json([
            'selected_date' => $selectedDate,
            'today_sales' => $sales,
            'today_orders' => $orders,
            'today_expenses' => $expenses,
            'today_cogs' => $cogs,
            'today_gross_profit' => $grossProfit,
            'today_profit' => $netProfit,
            'profit_margin' => round($margin, 1),
            'low_stock_count' => $lowStock,
            'out_of_stock_count' => $outOfStock,
            'sales_trend' => $salesTrend,
            'recent_orders' => $recentOrders,
            'top_items' => $topItemsRaw,
        ]);
    }
}
