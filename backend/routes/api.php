<?php

use App\Http\Controllers\Api\AdminProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/categories', [ProductController::class, 'categories']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);

Route::get('/orders', [OrderController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/order-items/{id}/download', [OrderController::class, 'download']);

Route::prefix('admin')->group(function () {
    Route::get('/products', [AdminProductController::class, 'index']);
    Route::post('/products', [AdminProductController::class, 'store']);
    Route::patch('/products/{id}/toggle', [AdminProductController::class, 'toggleActive']);
    Route::post('/products/{id}/keys', [AdminProductController::class, 'importKeys']);
    Route::delete('/products/{id}', [AdminProductController::class, 'destroy']);
    Route::patch('/products/{id}/restore', [AdminProductController::class, 'restore']);
});
