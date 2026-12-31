<?php

use App\Http\Controllers\Admin\CardController;
use App\Http\Controllers\Admin\CardImportController;
use App\Http\Controllers\Admin\CardSetController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ReferenceDataController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');

        Route::middleware('can:orders.view')->group(function (): void {
            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order:ulid}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('/orders/{order:ulid}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
            Route::get('/orders/{order:ulid}/packing-slip', [OrderController::class, 'packingSlip'])->name('orders.packing-slip');
        });
        Route::middleware('can:orders.manage')->group(function (): void {
            Route::patch('/orders/{order:ulid}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
            Route::patch('/orders/{order:ulid}/payment', [OrderController::class, 'recordPayment'])->name('orders.payment');
            Route::post('/orders/{order:ulid}/approve', [OrderController::class, 'approve'])->name('orders.approve');
            Route::post('/orders/{order:ulid}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
            Route::post('/orders/{order:ulid}/shipments', [OrderController::class, 'storeShipment'])->name('orders.shipments.store');
            Route::patch('/orders/{order:ulid}/shipments/{shipment}', [OrderController::class, 'updateShipment'])->name('orders.shipments.update');
        });
        Route::post('/orders/{order:ulid}/refund', [OrderController::class, 'refund'])
            ->middleware('can:orders.refund')
            ->name('orders.refund');

        Route::get('/products/export', [ProductController::class, 'export'])->middleware('can:products.view')->name('products.export');
        Route::get('/products/import', [ProductImportController::class, 'index'])->middleware('can:products.manage')->name('products.import.index');
        Route::post('/products/import', [ProductImportController::class, 'store'])->middleware('can:products.manage')->name('products.import.store');
        Route::get('/imports', [ImportController::class, 'index'])->middleware('can:products.manage')->name('imports.index');
        Route::get('/imports/{import:ulid}/errors', [ImportController::class, 'errors'])->middleware('can:products.manage')->name('imports.errors');
        Route::post('/products/bulk', [ProductController::class, 'bulk'])->middleware('can:products.manage')->name('products.bulk');
        Route::post('/products/{product}/restore', [ProductController::class, 'restore'])->middleware('can:products.manage')->name('products.restore');
        Route::post('/products/{product}/stock', [ProductController::class, 'stock'])->middleware('can:inventory.manage')->name('products.stock');
        Route::post('/products/{product}/images', [ProductImageController::class, 'store'])->middleware('can:products.manage')->name('products.images.store');
        Route::patch('/products/{product}/images/{image}', [ProductImageController::class, 'update'])->middleware('can:products.manage')->name('products.images.update');
        Route::delete('/products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->middleware('can:products.manage')->name('products.images.destroy');
        Route::resource('products', ProductController::class)->middlewareFor(['index', 'show'], 'can:products.view')->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:products.manage');

        Route::middleware('can:cards.manage')->group(function (): void {
            Route::resource('cards', CardController::class);
            Route::get('/card-imports', [CardImportController::class, 'index'])->name('card-imports.index');
            Route::post('/card-imports', [CardImportController::class, 'store'])->name('card-imports.store');
            Route::post('/cards/{card}/printings', [CardController::class, 'storePrinting'])->name('cards.printings.store');
            Route::patch('/cards/{card}/printings/{printing}', [CardController::class, 'updatePrinting'])->name('cards.printings.update');
            Route::delete('/cards/{card}/printings/{printing}', [CardController::class, 'destroyPrinting'])->name('cards.printings.destroy');
            Route::resource('card-sets', CardSetController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::get('/archetypes', [ReferenceDataController::class, 'index'])->defaults('kind', 'archetypes')->name('archetypes.index');
            Route::get('/rarities', [ReferenceDataController::class, 'index'])->defaults('kind', 'rarities')->name('rarities.index');
            Route::get('/conditions', [ReferenceDataController::class, 'index'])->defaults('kind', 'conditions')->name('conditions.index');
            Route::get('/languages', [ReferenceDataController::class, 'index'])->defaults('kind', 'languages')->name('languages.index');
            Route::get('/categories', [ReferenceDataController::class, 'index'])->defaults('kind', 'categories')->name('categories.index');
            foreach (['archetypes', 'rarities', 'conditions', 'languages', 'categories'] as $kind) {
                Route::post('/'.$kind, [ReferenceDataController::class, 'store'])->defaults('kind', $kind)->name($kind.'.store');
                Route::patch('/'.$kind.'/{id}', [ReferenceDataController::class, 'update'])->defaults('kind', $kind)->name($kind.'.update');
                Route::delete('/'.$kind.'/{id}', [ReferenceDataController::class, 'destroy'])->defaults('kind', $kind)->name($kind.'.destroy');
            }
        });
    });
