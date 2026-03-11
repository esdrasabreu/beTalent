<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\GatewayController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ─── Public routes ──────────────────────────────────────────────────────────
Route::post('/login', [AuthController::class, 'login']);
Route::post('/checkout', [CheckoutController::class, 'process']);

// ─── Protected routes ────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Gateways (ADMIN only)
    Route::middleware('role:ADMIN')->group(function () {
        Route::get('/gateways', [GatewayController::class, 'index']);
        Route::patch('/gateways/{gateway}/status',   [GatewayController::class, 'updateStatus']);
        Route::patch('/gateways/{gateway}/priority', [GatewayController::class, 'updatePriority']);
    });

    // Users CRUD (ADMIN, MANAGER)
    Route::middleware('role:ADMIN,MANAGER')->group(function () {
        Route::get('/users',          [UserController::class, 'index']);
        Route::get('/users/{user}',   [UserController::class, 'show']);
        Route::post('/users',         [UserController::class, 'store']);
        Route::patch('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}',[UserController::class, 'destroy']);
    });

    // Products CRUD (ADMIN, MANAGER, FINANCE)
    Route::middleware('role:ADMIN,MANAGER,FINANCE')->group(function () {
        Route::get('/products',             [ProductController::class, 'index']);
        Route::get('/products/{product}',   [ProductController::class, 'show']);
        Route::post('/products',            [ProductController::class, 'store']);
        Route::patch('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}',[ProductController::class, 'destroy']);
    });

    // Clients (all authenticated roles)
    Route::get('/clients',            [ClientController::class, 'index']);
    Route::get('/clients/{client}',   [ClientController::class, 'show']);

    // Transactions (all authenticated roles can list/view)
    Route::get('/transactions',                 [TransactionController::class, 'index']);
    Route::get('/transactions/{transaction}',   [TransactionController::class, 'show']);

    // Refund (ADMIN, FINANCE)
    Route::middleware('role:ADMIN,FINANCE')->group(function () {
        Route::post('/transactions/{transaction}/refund', [TransactionController::class, 'refund']);
    });
});
