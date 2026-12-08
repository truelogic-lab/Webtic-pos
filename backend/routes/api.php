<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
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

Route::post('/login', [AuthController::class, 'login']);
Route::get('/public-settings', function () {
    return \App\Models\Setting::select('company_name', 'logo_path', 'phone', 'address', 'receipt_footer', 'tax_rate', 'show_tax', 'show_discount')->first() 
        ?? response()->json(['company_name' => 'Webtic POS']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    
    Route::apiResource('menu-items', MenuItemController::class);
    Route::apiResource('categories', CategoryController::class)->only(['index', 'store', 'destroy']);
    Route::apiResource('units', UnitController::class)->only(['index', 'store']);
    Route::apiResource('orders', OrderController::class)->only(['index', 'store']);
    Route::apiResource('expenses', ExpenseController::class)->only(['index', 'store', 'destroy']);
    Route::apiResource('purchases', PurchaseController::class)->only(['index', 'store']);
    Route::apiResource('users', UserController::class)->except(['show']);
    
    Route::get('/dashboard', [DashboardController::class, 'stats']);
    Route::get('/settings', [SettingController::class, 'show']);
    Route::post('/settings', [SettingController::class, 'update']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);

    Route::get('/register/current', [RegisterController::class, 'current']);
    Route::post('/register/open', [RegisterController::class, 'open']);
    Route::post('/register/{register}/close', [RegisterController::class, 'close']);
});

// Register Management (Appended)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/register/current', [\App\Http\Controllers\Api\RegisterController::class, 'current']);
    Route::post('/register/open', [\App\Http\Controllers\Api\RegisterController::class, 'open']);
    Route::post('/register/{register}/close', [\App\Http\Controllers\Api\RegisterController::class, 'close']);
    Route::get('/register/history', [\App\Http\Controllers\Api\RegisterController::class, 'history']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/register/history', [\App\Http\Controllers\Api\RegisterController::class, 'history']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('expense-categories', \App\Http\Controllers\Api\ExpenseCategoryController::class)->only(['index', 'store']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/reports/summary', [\App\Http\Controllers\Api\ReportController::class, 'summary']);
});
