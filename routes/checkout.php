<?php

use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Orders\OrderConfirmationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'throttle:checkout'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/zr-express-quote', [CheckoutController::class, 'quoteZRExpress'])->name('checkout.zr-express.quote');
    Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.coupon.apply');
    Route::delete('/checkout/coupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/orders/{order:ulid}/confirmation', [OrderConfirmationController::class, 'show'])
        ->name('orders.confirmation');
});
