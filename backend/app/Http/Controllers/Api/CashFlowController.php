<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashFlowController extends Controller
{
    public function index(Request $request)
    {
        $year = $request->query('year', now()->year);

        // 1. Total Sales (Income)
        $totalSales = (float) Order::whereYear('created_at', $year)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->sum('total');
        
        // 2. Total Expenses (Operating + COGS)
        $cogs = (float) \App\Models\OrderItem::whereHas('order', function($q) use ($year) {
            $q->whereYear('created_at', $year)
              ->where('status', 'completed')
              ->whereNotNull('paid_at');
        })->join('menu_items', 'order_items.menu_item_id', '=', 'menu_items.id')
          ->sum(DB::raw('order_items.quantity * menu_items.buying_price'));
        
        $operatingExpenses = (float) Expense::whereYear('created_at', $year)->sum('amount');
        $totalExpenses = $cogs + $operatingExpenses;

        // 3. Cash Balance (Current Cash in Drawer + Bank)
        // For simplicity, we calculate total cash received minus change minus expenses
        $cashReceived = (float) Order::whereYear('created_at', $year)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->where('payment_method', 'cash')
            ->sum('cash_received');
        $changeGiven = (float) Order::whereYear('created_at', $year)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->where('payment_method', 'cash')
            ->sum('change_amount');
        $cashBalance = $cashReceived - $changeGiven - $operatingExpenses;

        // 4. Monthly Data (For Chart)
        $monthlySales = Order::whereYear('created_at', $year)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->select(DB::raw('EXTRACT(MONTH FROM created_at) as month'), DB::raw('SUM(total) as total'))
            ->groupBy('month')->pluck('total', 'month')->toArray();

        $monthlyExpenses = Expense::whereYear('created_at', $year)
            ->select(DB::raw('EXTRACT(MONTH FROM created_at) as month'), DB::raw('SUM(amount) as total'))
            ->groupBy('month')->pluck('total', 'month')->toArray();

        $monthlyData = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyData[] = [
                'month' => $i,
                'income' => $monthlySales[$i] ?? 0,
                'expense' => $monthlyExpenses[$i] ?? 0,
                'profit' => ($monthlySales[$i] ?? 0) - ($monthlyExpenses[$i] ?? 0)
            ];
        }

        // 5. Top Expenses (For Doughnut Chart)
        $topExpenses = Expense::whereYear('created_at', $year)
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        // 6. Cash Flow Ledger (Combining Sales and Expenses)
        $salesLedger = Order::whereYear('created_at', $year)
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->select('created_at as date', 'reference as description', DB::raw("'Income' as type"), 'total as amount')
            ->get();
        
        $expenseLedger = Expense::whereYear('created_at', $year)
            ->select('created_at as date', 'title as description', DB::raw("'Expense' as type"), 'amount')
            ->get();

        $ledger = $salesLedger->concat($expenseLedger)->sortByDesc('date')->take(20)->values();

        return response()->json([
            'year' => $year,
            'kpis' => [
                'cash_balance' => round($cashBalance, 2),
                'total_income' => round($totalSales, 2),
                'total_expenses' => round($totalExpenses, 2),
            ],
            'monthly_data' => $monthlyData,
            'top_expenses' => $topExpenses,
            'ledger' => $ledger
        ]);
    }
}
