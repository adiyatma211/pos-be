<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReceiptController;
use App\Http\Controllers\Api\StockLogController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', fn () => response()->json(['status' => 'ok']));
    Route::post('products/search', [ProductController::class, 'search']);
    Route::apiResource('categories', CategoryController::class)->except(['show']);
    Route::apiResource('products', ProductController::class)->except(['show']);
    Route::apiResource('transactions', TransactionController::class)->only(['index', 'store', 'show']);

    // Receipt routes
    Route::prefix('receipts')->group(function () {
        Route::post('upload', [ReceiptController::class, 'upload']); // Upload PDF from FE
        Route::post('transactions/{transaction}', [ReceiptController::class, 'generate']); // Generate in BE (fallback)
        Route::get('transactions/{transaction}', [ReceiptController::class, 'getByTransaction']);
        Route::get('{receipt}/download', [ReceiptController::class, 'download'])->name('receipts.download');
        Route::delete('{receipt}', [ReceiptController::class, 'destroy']);
    });

    Route::get('stock-logs', [StockLogController::class, 'index']);
    Route::post('stock-logs', [StockLogController::class, 'store']);

    Route::get('dashboard/summary', [DashboardController::class, 'summary']);
});
