<?php

use App\Http\Controllers\Api\AdminProductController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// 公開存取
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/categories', [ProductController::class, 'categories']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);

// 需登入（Sanctum Bearer Token）
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/order-items/{id}/download', [OrderController::class, 'download']);
});

// 管理員專用（需登入且具 admin 角色）
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/products', [AdminProductController::class, 'index']);
    Route::post('/products', [AdminProductController::class, 'store']);
    Route::patch('/products/{id}/toggle', [AdminProductController::class, 'toggleActive']);
    Route::post('/products/{id}/keys', [AdminProductController::class, 'importKeys']);
    Route::delete('/products/{id}', [AdminProductController::class, 'destroy']);
    Route::patch('/products/{id}/restore', [AdminProductController::class, 'restore']);
});
