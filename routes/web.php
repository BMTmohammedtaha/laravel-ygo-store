<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocationsController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Storefront\StorefrontController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::match(['GET', 'POST'], '/locale', [LocaleController::class, 'update'])->middleware('throttle:30,1')->name('locale.update');
Route::get('/locations/wilayas', [LocationsController::class, 'wilayas'])->middleware('throttle:60,1')->name('locations.wilayas');
Route::get('/locations/wilayas/{wilaya}/baladiyas', [LocationsController::class, 'baladiyas'])->middleware('throttle:60,1')->name('locations.baladiyas');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
require __DIR__.'/storefront.php';
require __DIR__.'/cart.php';
require __DIR__.'/account.php';
require __DIR__.'/checkout.php';
require __DIR__.'/admin.php';
