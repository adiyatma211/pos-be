<?php

use App\Http\Controllers\Api\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Receipt download route
Route::get('receipts/{receipt}/download', [ReceiptController::class, 'download'])->name('receipts.download');
