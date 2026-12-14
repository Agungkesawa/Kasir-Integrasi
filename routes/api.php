<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentCallbackController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

// CRUD Produk
Route::get('/products', [ProductController::class, 'index']);
Route::post('/products', [ProductController::class, 'store']);
Route::put('/products/{id}', [ProductController::class, 'update']);
Route::delete('/products/{id}', [ProductController::class, 'destroy']);

// Order & Pembayaran
Route::get('/orders', [OrderController::class, 'index']);
Route::get('/orders/{id}', [OrderController::class, 'show']);
Route::post('/orders', [OrderController::class, 'store']);


// Webhook / Callback Midtrans
Route::post('/payments/midtrans/callback', [PaymentCallbackController::class, 'handleMidtrans']);

// Buku Besar & Rekonsiliasi Harian
Route::get('/journals', [ReportController::class, 'journals']);
Route::get('/reconciliations', [ReportController::class, 'reconciliationShow']);
Route::post('/reconciliations/generate', [ReportController::class, 'reconciliationGenerate']);
