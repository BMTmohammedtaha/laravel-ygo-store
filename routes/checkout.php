<?php

use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Orders\OrderConfirmationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders/{order:ulid}/confirmation', [OrderConfirmationController::class, 'show'])
        ->name('orders.confirmation');
});
