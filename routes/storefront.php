<?php

use App\Http\Controllers\Storefront\ContactController;
use App\Http\Controllers\Storefront\StaticPageController;
use App\Http\Controllers\Storefront\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [StorefrontController::class, 'catalog'])->defaults('catalog', 'products')->name('products.index');
Route::get('/products/{product:ulid}', [StorefrontController::class, 'product'])->name('products.show');
foreach (['singles', 'decks', 'sets', 'sealed', 'lots', 'accessories', 'playmats', 'sleeves'] as $catalog) {
    Route::get('/'.$catalog, [StorefrontController::class, 'catalog'])->defaults('catalog', $catalog)->name($catalog.'.index');
}
Route::get('/cards', [StorefrontController::class, 'cards'])->name('cards.index');
Route::get('/cards/{card:slug}', [StorefrontController::class, 'card'])->name('cards.show');
Route::get('/card-sets', [StorefrontController::class, 'cardSets'])->name('card-sets.index');
Route::get('/search', [StorefrontController::class, 'search'])->name('search.index');
Route::get('/search/suggestions', [StorefrontController::class, 'suggestions'])->middleware('throttle:search-suggestions')->name('search.suggestions');
Route::get('/advanced-search', [StorefrontController::class, 'advancedSearch'])->name('search.advanced');
Route::get('/contact', [ContactController::class, 'show'])->name('contact.show');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
foreach (['about', 'faq', 'shipping-policy', 'return-policy', 'privacy-policy', 'terms'] as $slug) {
    Route::get('/'.$slug, [StaticPageController::class, 'show'])->defaults('slug', $slug)->name('pages.'.$slug);
}
Route::get('/pages/{slug}', [StaticPageController::class, 'show'])->name('pages.show');
