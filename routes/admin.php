<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:admin.access'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order:ulid}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order:ulid}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order:ulid}/approve', [OrderController::class, 'approve'])->name('orders.approve');
        Route::post('/orders/{order:ulid}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    });
