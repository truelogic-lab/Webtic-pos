<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\MenuItem;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class BalanceSheetController extends Controller
{
    public function index()
    {
        // ASSETS
        // 1. Cash on hand (Total cash received - change - expenses - purchases paid)
        $cashIn = (float) Order::sum('cash_received');
        $cashOutChange = (float) Order::sum('change_amount');
        $cashOutExpenses = (float) Expense::sum('amount');
        $cashOutPurchases = (float) Purchase::sum('total_amount');
        $cashOnHand = $cashIn - $cashOutChange - $cashOutExpenses - $cashOutPurchases;

        // 2. M-Pesa balance (Total M-Pesa sales)
        $mpesaBalance = (float) Order::where('payment_method', 'mpesa')->sum('total');

        // 3. Inventory value (Quantity x Buying Price)
        $inventoryValue = (float) MenuItem::sum(DB::raw('quantity * buying_price'));

        // 4. Accounts Receivable (Customers who owe us)
        $receivables = (float) Customer::sum('credit_balance');

        $totalAssets = $cashOnHand + $mpesaBalance + $inventoryValue + $receivables;

        // LIABILITIES
        // 1. Accounts Payable (Money we owe suppliers)
        $payables = (float) Supplier::sum('balance');

        $totalLiabilities = $payables;

        // EQUITY
        // Equity = Assets - Liabilities
        $equity = $totalAssets - $totalLiabilities;

        return response()->json([
            'assets' => [
                'cash_on_hand' => round($cashOnHand, 2),
                'mpesa_balance' => round($mpesaBalance, 2),
                'inventory_value' => round($inventoryValue, 2),
                'accounts_receivable' => round($receivables, 2),
                'total_assets' => round($totalAssets, 2),
            ],
            'liabilities' => [
                'accounts_payable' => round($payables, 2),
                'total_liabilities' => round($totalLiabilities, 2),
            ],
            'equity' => round($equity, 2),
            'generated_at' => now(),
        ]);
    }
}
