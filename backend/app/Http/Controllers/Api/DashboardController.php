<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Expense;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $selectedDate = $request->query('date', now()->toDateString());
        $dateObj = Carbon::parse($selectedDate);

        $sales = Order::whereDate('created_at', $selectedDate)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->sum('total');

        $orders = Order::whereDate('created_at', $selectedDate)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->count();
        $expenses = Expense::whereDate('created_at', $selectedDate)->sum('amount');
        
        $cogs = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereDate('orders.created_at', $selectedDate)
            ->where('orders.status', 'completed')
            ->whereNotNull('orders.paid_at')
            ->sum(DB::raw('order_items.quantity * order_items.unit_cost'));

        $grossProfit = $sales - $cogs;
        $netProfit = $grossProfit - $expenses;
        $margin = $sales > 0 ? ($netProfit / $sales) * 100 : 0;

        // Payment Breakdown
        $cashSales = Order::whereDate('created_at', $selectedDate)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->where('payment_method', 'cash')
            ->sum('cash_received');

        $changeGiven = Order::whereDate('created_at', $selectedDate)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->where('payment_method', 'cash')
            ->sum('change_amount');

        $mpesaSales = Order::whereDate('created_at', $selectedDate)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->where('payment_method', 'mpesa')
            ->sum('total');

        $lowStock = MenuItem::where('quantity', '>', 0)->where('quantity', '<=', 10)->count();
        $outOfStock = MenuItem::where('quantity', '<=', 0)->orWhere('is_available', false)->count();

        $startDate = $dateObj->copy()->subDays(29)->startOfDay();
        $endDate = $dateObj->copy()->endOfDay();
        $rawTrend = Order::select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(total) as amount'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->groupBy('date')->pluck('amount', 'date')->toArray();

        $salesTrend = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = $dateObj->copy()->subDays($i)->toDateString();
            $salesTrend[] = ['date' => $date, 'amount' => isset($rawTrend[$date]) ? (float)$rawTrend[$date] : 0];
        }

        $recentOrders = Order::with('items.menuItem', 'user')
            ->whereDate('created_at', $selectedDate)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->latest()
            ->take(5)
            ->get();

        $topItemsRaw = OrderItem::whereHas('order', function($q) use ($selectedDate) {
            $q->whereDate('created_at', $selectedDate)
              ->where('status', 'completed')
              ->whereNotNull('paid_at');
        })->select('menu_item_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(quantity * price) as revenue'))
          ->groupBy('menu_item_id')->orderByDesc('total_qty')->take(5)->with('menuItem')->get();

        return response()->json([
            'selected_date' => $selectedDate,
            'today_sales' => $sales,
            'today_orders' => $orders,
            'today_expenses' => $expenses,
            'today_cogs' => $cogs,
            'today_gross_profit' => $grossProfit,
            'today_profit' => $netProfit,
            'profit_margin' => round($margin, 1),
            'cash_sales' => $cashSales - $changeGiven,
            'mpesa_sales' => $mpesaSales,
            'low_stock_count' => $lowStock,
            'out_of_stock_count' => $outOfStock,
            'sales_trend' => $salesTrend,
            'recent_orders' => $recentOrders,
            'top_items' => $topItemsRaw,
        ]);
    }
}
