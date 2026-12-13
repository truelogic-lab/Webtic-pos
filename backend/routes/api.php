<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerOrderController;
use App\Http\Controllers\Api\PublicOrderController;
use App\Http\Controllers\Api\MenuItemController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\UnitController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\CashFlowController;
use App\Http\Controllers\Api\CashBookController;
use App\Http\Controllers\Api\DailyReportController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\KitchenController;
use App\Http\Controllers\Api\RestaurantTableController;
use App\Http\Controllers\Api\BalanceSheetController;
use App\Http\Controllers\Api\FinancialAccountController;
use App\Http\Controllers\Api\JournalEntryController;
use App\Http\Controllers\Api\BankTransactionController;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES (No auth required)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);

Route::get('/public-settings', function () {
    return \App\Models\Setting::select('company_name', 'logo_path', 'phone', 'address', 'receipt_footer', 'tax_rate', 'tax_inclusive', 'show_tax', 'show_discount', 'receipt_header', 'receipt_show_logo', 'receipt_show_business_info', 'receipt_show_qr', 'receipt_qr_content')->first()
        ?? response()->json(['company_name' => 'Webtic POS']);
});


// Public QR customer ordering
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/public/order/{token}', [PublicOrderController::class, 'show']);
});

Route::middleware('throttle:5,1')->group(function () {
    Route::post('/public/order/{token}', [PublicOrderController::class, 'store']);
});

/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES (Any logged-in user)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Cashier-accessible endpoints
    Route::get('/menu-items', [MenuItemController::class, 'index']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/units', [UnitController::class, 'index']);
    Route::get('/tables', [RestaurantTableController::class, 'index']);
    Route::get('/settings', [SettingController::class, 'show']);
    Route::get('/settings/order-token', [SettingController::class, 'publicOrderQr']);

    // Orders: anyone can create and view their own, only admin can list all
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/held', [OrderController::class, 'held']);
    Route::get('/orders/{id}/resume', [OrderController::class, 'resume']);
    Route::delete('/orders/{id}/cancel', [OrderController::class, 'cancelHeld']);

    // Customer QR orders: admin and cashier only
    Route::middleware('role:admin,cashier')->group(function () {
        Route::get('/customer-orders', [CustomerOrderController::class, 'index']);
        Route::get('/customer-orders/accepted', [CustomerOrderController::class, 'accepted']);
        Route::get('/customer-orders/{order}', [CustomerOrderController::class, 'showAccepted']);
        Route::post('/customer-orders/{order}/accept', [CustomerOrderController::class, 'accept']);
        Route::post('/customer-orders/{order}/reject', [CustomerOrderController::class, 'reject']);
        Route::post('/customer-orders/{order}/checkout', [CustomerOrderController::class, 'checkout']);
    });

    // Kitchen: everyone can see pending orders
    Route::get('/kitchen', [KitchenController::class, 'index']);
    Route::post('/kitchen/{order}/done', [KitchenController::class, 'markDone']);

    // Register: user-specific (anyone can manage their own)
    Route::get('/register/current', [RegisterController::class, 'current']);
    Route::post('/register/open', [RegisterController::class, 'open']);
    Route::post('/register/{register}/close', [RegisterController::class, 'close']);
    Route::get('/register/history', [RegisterController::class, 'history']);

    // Expenses: cashiers can create/view, only admin can delete
    Route::get('/expenses', [ExpenseController::class, 'index']);
    Route::get('/expenses/{expense}/attachment', [ExpenseController::class, 'attachment']);
    Route::post('/expenses', [ExpenseController::class, 'store']);
    Route::get('/expense-categories', [\App\Http\Controllers\Api\ExpenseCategoryController::class, 'index']);
    Route::post('/expense-categories', [\App\Http\Controllers\Api\ExpenseCategoryController::class, 'store']);

    // Notifications: user-specific
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
});

/*
|--------------------------------------------------------------------------
| ADMIN-ONLY ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    // Dashboard & Financial Reports
    Route::get('/dashboard', [DashboardController::class, 'stats']);
    Route::get('/reports/summary', [ReportController::class, 'summary']);
    Route::get('/reports/cash-flow', [CashFlowController::class, 'index']);

    // Cashbook
    Route::get('/cash-book', [CashBookController::class, 'index']);
    Route::post('/cash-book', [CashBookController::class, 'store']);
    Route::put('/cash-book/{entry}', [CashBookController::class, 'update']);
    Route::get('/cash-book/{entry}/receipt', [CashBookController::class, 'downloadReceipt']);
    Route::get('/reports/daily', [DailyReportController::class, 'show']);
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::get('/balance-sheet', [BalanceSheetController::class, 'index']);
    Route::get('/financial-accounts', [FinancialAccountController::class, 'index']);
    Route::post('/financial-accounts', [FinancialAccountController::class, 'store']);
    Route::put('/financial-accounts/{id}', [FinancialAccountController::class, 'update']);
    Route::delete('/financial-accounts/{id}', [FinancialAccountController::class, 'destroy']);
    Route::post('/financial-accounts/{id}/deactivate', [FinancialAccountController::class, 'deactivate']);

    // Bank Transactions
    Route::get('/bank-transactions/overview', [BankTransactionController::class, 'overview']);
    Route::get('/chart-of-accounts', [BankTransactionController::class, 'chartOfAccounts']);
    Route::get('/daily-journal', [BankTransactionController::class, 'dailyJournal']);

    Route::post('/bank-transactions/expenses', [BankTransactionController::class, 'postExpenses']);
    Route::post('/bank-transactions/sales', [BankTransactionController::class, 'postSale']);
    Route::post('/bank-transactions/transfers', [BankTransactionController::class, 'transfer']);
    Route::post('/bank-transactions/owner-equity', [BankTransactionController::class, 'ownerEquity']);
    Route::post('/bank-transactions/journal-entries', [BankTransactionController::class, 'manualJournal']);

    Route::get('/journal-entries', [JournalEntryController::class, 'index']);
    Route::get('/journal-entries/{id}', [JournalEntryController::class, 'show']);
    Route::post('/journal-entries', [JournalEntryController::class, 'store']);
    Route::post('/journal-entries/{id}/reverse', [JournalEntryController::class, 'reverse']);
    Route::post('/accounting/opening-balances', [JournalEntryController::class, 'openingBalance']);
    Route::get('/inventory', [InventoryController::class, 'index']);

    // Full Order History (all sales)
    Route::get('/orders', [OrderController::class, 'index']);

    // Menu Management
    Route::post('/menu-items', [MenuItemController::class, 'store']);
    Route::post('/menu-items/{menuItem}', [MenuItemController::class, 'update']);
    Route::delete('/menu-items/{menuItem}', [MenuItemController::class, 'destroy']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
    Route::post('/units', [UnitController::class, 'store']);

    // Tables
    Route::post('/tables', [RestaurantTableController::class, 'store']);
    Route::get('/tables/{table}/qr', [RestaurantTableController::class, 'qr']);
    Route::post('/tables/{table}', [RestaurantTableController::class, 'update']);
    Route::delete('/tables/{table}', [RestaurantTableController::class, 'destroy']);
    Route::post('/tables/{table}/clear', [RestaurantTableController::class, 'clear']);

    // Purchases
    Route::get('/purchases', [PurchaseController::class, 'index']);
    Route::post('/purchases', [PurchaseController::class, 'store']);

    // Customers & Suppliers
    Route::apiResource('customers', CustomerController::class);
    Route::apiResource('suppliers', SupplierController::class);

    // Staff Management
    Route::apiResource('users', UserController::class)->except(['show']);

    // System Settings (only admin can change)
    Route::get('/settings/public-order-qr', [SettingController::class, 'publicOrderQr']);
    Route::post('/settings', [SettingController::class, 'update']);
    Route::delete('/settings/logo', [SettingController::class, 'destroyLogo']);

    // Delete expenses (only admin)
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy']);
});

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/audit-logs', function () {
        return \App\Models\AuditLog::with('user')->latest()->take(200)->get();
    });
});

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('/payments/{order}/verify', [\App\Http\Controllers\Api\PaymentController::class, 'verify']);
});
