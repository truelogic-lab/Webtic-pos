<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Expense;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function summary(Request $request)
    {
        $startDate = $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());

        // 1. Core Financials
        $sales = (float) Order::whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->sum('total');

        $orders = Order::whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->count();
        
        $cogs = (float) OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween(DB::raw('DATE(orders.created_at)'), [$startDate, $endDate])
            ->where('orders.status', 'completed')
            ->whereNotNull('orders.paid_at')
            ->sum(DB::raw('order_items.quantity * order_items.unit_cost'));

        $expenses = (float) Expense::whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])->sum('amount');
        $grossProfit = $sales - $cogs;
        $netProfit = $grossProfit - $expenses;

        // 2. Cash Details
        $cashReceived = (float) Order::whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->where('payment_method', 'cash')
            ->sum('cash_received');

        $changeGiven = (float) Order::whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->where('payment_method', 'cash')
            ->sum('change_amount');
        $netCash = $cashReceived - $changeGiven;

        // 3. Expense Breakdown
        $expenseBreakdown = Expense::whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])
            ->select('category', DB::raw('SUM(amount) as total'))->groupBy('category')->get();

        // 4. Staff Performance
        $staffSales = Order::whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->select('user_id', DB::raw('SUM(total) as revenue'), DB::raw('COUNT(*) as order_count'))
            ->groupBy('user_id')->with('user')->get();

        return response()->json([
            'period' => ['start' => $startDate, 'end' => $endDate],
            'financials' => [
                'sales' => round($sales, 2),
                'cogs' => round($cogs, 2),
                'expenses' => round($expenses, 2),
                'gross_profit' => round($grossProfit, 2),
                'net_profit' => round($netProfit, 2),
                'cash_collected' => round($netCash, 2)
            ],
            'cash_received' => round($cashReceived, 2),
            'change_given' => round($changeGiven, 2),
            'expense_breakdown' => $expenseBreakdown,
            'staff_performance' => $staffSales,
        ]);
    }
}
