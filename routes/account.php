<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\SetPasswordController;
use App\Http\Controllers\Account\ShipmentTrackingController;
use App\Http\Controllers\Account\WishlistController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Middleware\RedirectOAuthUserToSetPassword;
/* @chisel-password-confirmation */
use Illuminate\Auth\Middleware\RequirePassword;
/* @end-chisel-password-confirmation */
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])
    ->prefix('account')
    ->name('account.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order:ulid}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order:ulid}/shipments/{shipment}/tracking', ShipmentTrackingController::class)->middleware('throttle:30,1')->name('orders.shipments.tracking');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('/password', [PasswordController::class, 'update'])->name('password.update');
        Route::get('/password/set', [SetPasswordController::class, 'edit'])->name('password.set');
        Route::put('/password/set', [SetPasswordController::class, 'update'])->name('password.set.update');
        Route::get('/security', [SecurityController::class, 'edit'])
            ->middleware(RedirectOAuthUserToSetPassword::class)
            /* @chisel-password-confirmation */
            ->middleware(RequirePassword::class)
            /* @end-chisel-password-confirmation */
            ->name('security.edit');

        Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::get('/addresses/{address}/edit', [AddressController::class, 'edit'])->name('addresses.edit');
        Route::patch('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');

        Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('/wishlist/{product}', [WishlistController::class, 'store'])->name('wishlist.store');
        Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
    });
