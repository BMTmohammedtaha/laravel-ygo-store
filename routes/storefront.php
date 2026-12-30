<?php

use App\Http\Controllers\Storefront\CardController;
use App\Http\Controllers\Storefront\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product:ulid}', [ProductController::class, 'show'])->name('products.show');

Route::get('/cards', [CardController::class, 'index'])->name('cards.index');
Route::get('/cards/{card:slug}', [CardController::class, 'show'])->name('cards.show');
