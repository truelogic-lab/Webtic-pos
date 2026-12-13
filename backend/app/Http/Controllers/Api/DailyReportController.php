<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Expense;
use App\Models\Register;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DailyReportController extends Controller
{
    public function show(Request $request)
    {
        $date = $request->query('date', now()->toDateString());

        // 1. Overall Day Totals
        $orders = Order::whereDate('created_at', $date)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->get();
        $totalSales = $orders->sum('total');
        $totalOrders = $orders->count();
        
        $cashReceived = $orders->sum('cash_received');
        $changeGiven = $orders->sum('change_amount');
        $netCash = $cashReceived - $changeGiven;

        // 2. Expenses for that day
        $expenses = Expense::whereDate('created_at', $date)->get();
        $totalExpenses = $expenses->sum('amount');

        // 3. Shift Summary (Who worked)
        $shifts = Register::whereDate('opened_at', $date)
            ->with('user')
            ->get()
            ->map(function ($shift) {
                return [
                    'user' => $shift->user->name ?? 'Unknown',
                    'opened_at' => $shift->opened_at,
                    'closed_at' => $shift->closed_at,
                    'opening_float' => $shift->opening_float,
                    'closing_cash' => $shift->closing_cash,
                    'difference' => $shift->difference,
                    'status' => $shift->status,
                ];
            });

        // 4. Item Sales Summary
        $itemSales = OrderItem::whereHas('order', function ($q) use ($date) {
            $q->whereDate('created_at', $date)
              ->where('status', 'completed')
              ->whereNotNull('paid_at');
        })->select(
            'menu_item_id',
            DB::raw('SUM(quantity) as total_qty'),
            DB::raw('SUM(quantity * price) as revenue')
        )
        ->groupBy('menu_item_id')
        ->orderByDesc('total_qty')
        ->with('menuItem')
        ->take(10)
        ->get();

        // 5. Payment Breakdown
        // (Assuming all are cash for now, but this is ready for M-Pesa)
        $paymentSummary = [
            'cash' => round($netCash, 2),
            // 'mpesa' => 0,
            // 'card' => 0,
        ];

        return response()->json([
            'date' => $date,
            'totals' => [
                'sales' => round($totalSales, 2),
                'orders' => $totalOrders,
                'expenses' => round($totalExpenses, 2),
                'net_cash' => round($netCash, 2),
                'net_profit' => round($totalSales - $totalExpenses, 2),
            ],
            'payment_summary' => $paymentSummary,
            'shifts' => $shifts,
            'item_sales' => $itemSales,
        ]);
    }
}
