<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReceiptController;
use App\Http\Controllers\Api\StockLogController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public routes
    Route::get('health', fn () => response()->json(['status' => 'ok']));
    
    // Authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
        Route::get('profile', [AuthController::class, 'profile'])->middleware('auth:sanctum');
        Route::post('refresh', [AuthController::class, 'refresh'])->middleware('auth:sanctum');
        Route::post('switch-location', [AuthController::class, 'switchLocation'])->middleware('auth:sanctum');
        Route::get('locations', [AuthController::class, 'locations'])->middleware('auth:sanctum');
        Route::post('set-primary-location', [AuthController::class, 'setPrimaryLocation'])->middleware('auth:sanctum');
    });

    // Protected routes
    Route::middleware(['auth:sanctum', 'location'])->group(function () {
        // Dashboard routes
        Route::get('dashboard/summary', [DashboardController::class, 'summary'])
            ->middleware('permission:dashboard.view');

        // Product routes
        Route::apiResource('products', ProductController::class)->except(['show']);
        Route::post('products/search', [ProductController::class, 'search'])
            ->middleware('permission:products.view');
        Route::get('products', [ProductController::class, 'index'])
            ->middleware('permission:products.view');
        Route::post('products', [ProductController::class, 'store'])
            ->middleware('permission:products.create');
        Route::put('products/{product}', [ProductController::class, 'update'])
            ->middleware('permission:products.edit');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])
            ->middleware('permission:products.delete');

        // Category routes
        Route::apiResource('categories', CategoryController::class)->except(['show']);
        Route::get('categories', [CategoryController::class, 'index'])
            ->middleware('permission:categories.view');
        Route::post('categories', [CategoryController::class, 'store'])
            ->middleware('permission:categories.create');
        Route::put('categories/{category}', [CategoryController::class, 'update'])
            ->middleware('permission:categories.edit');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])
            ->middleware('permission:categories.delete');

        // Transaction routes
        Route::apiResource('transactions', TransactionController::class)->only(['index', 'store', 'show']);
        Route::get('transactions', [TransactionController::class, 'index'])
            ->middleware('permission:transactions.view');
        Route::post('transactions', [TransactionController::class, 'store'])
            ->middleware('permission:transactions.create');
        Route::get('transactions/{transaction}', [TransactionController::class, 'show'])
            ->middleware('permission:transactions.view');

        // Receipt routes
        Route::prefix('receipts')->group(function () {
            Route::post('upload', [ReceiptController::class, 'upload'])
                ->middleware('permission:receipts.upload'); // Upload PDF from FE
            Route::post('transactions/{transaction}', [ReceiptController::class, 'generate'])
                ->middleware('permission:receipts.generate'); // Generate in BE (fallback)
            Route::get('transactions/{transaction}', [ReceiptController::class, 'getByTransaction'])
                ->middleware('permission:receipts.view');
            Route::get('{receipt}/download', [ReceiptController::class, 'download'])
                ->middleware('permission:receipts.download')
                ->name('receipts.download');
            Route::delete('{receipt}', [ReceiptController::class, 'destroy'])
                ->middleware('permission:receipts.delete');
        });

        // Stock routes
        Route::get('stock-logs', [StockLogController::class, 'index'])
            ->middleware('permission:stock.view');
        Route::post('stock-logs', [StockLogController::class, 'store'])
            ->middleware('permission:stock.adjust');

        // User management routes (for super_admin and regional_manager)
        Route::middleware('role:super_admin|regional_manager')->group(function () {
            Route::get('users', function () {
                return response()->json(['message' => 'Users endpoint - implement user management']);
            })->middleware('permission:users.view');
            
            Route::post('users', function () {
                return response()->json(['message' => 'Create user endpoint - implement user creation']);
            })->middleware('permission:users.create');
            
            Route::put('users/{user}', function ($user) {
                return response()->json(['message' => "Update user {$user} endpoint - implement user update"]);
            })->middleware('permission:users.edit');
            
            Route::delete('users/{user}', function ($user) {
                return response()->json(['message' => "Delete user {$user} endpoint - implement user deletion"]);
            })->middleware('permission:users.delete');
        });

        // System management routes (for super_admin only)
        Route::middleware('role:super_admin')->group(function () {
            Route::get('system/settings', function () {
                return response()->json(['message' => 'System settings endpoint - implement system management']);
            })->middleware('permission:system.view');
            
            Route::post('system/settings', function () {
                return response()->json(['message' => 'Update system settings endpoint - implement system update']);
            })->middleware('permission:system.edit');
        });

        // Reports routes
        Route::prefix('reports')->group(function () {
            Route::get('sales', function () {
                return response()->json(['message' => 'Sales reports endpoint - implement sales reports']);
            })->middleware('permission:reports.sales');
            
            Route::get('inventory', function () {
                return response()->json(['message' => 'Inventory reports endpoint - implement inventory reports']);
            })->middleware('permission:reports.inventory');
            
            Route::get('financial', function () {
                return response()->json(['message' => 'Financial reports endpoint - implement financial reports']);
            })->middleware('permission:reports.financial');
        });
    });
});
