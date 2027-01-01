<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CardController;
use App\Http\Controllers\Admin\CardImportController;
use App\Http\Controllers\Admin\CardSetController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HomepageSectionController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\OAuthSettingsController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\ProductBulkCreateController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ReferenceDataController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShippingMethodController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\YgoProDeckController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
        Route::get('/account', AccountController::class)->name('account');

        Route::middleware('can:orders.create')->group(function (): void {
            Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
            Route::post('/orders/shipping-rate', [OrderController::class, 'shippingRate'])->middleware('throttle:10,1')->name('orders.shipping-rate');
            Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        });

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
            Route::post('/orders/{order:ulid}/shipments/{shipment}/zr-express-sync', [OrderController::class, 'syncZrExpressShipment'])->name('orders.shipments.zr-express-sync');
            Route::post('/orders/{order:ulid}/zr-express-booking', [OrderController::class, 'bookZrExpressShipment'])->name('orders.zr-express-booking');
        });
        Route::post('/orders/{order:ulid}/refund', [OrderController::class, 'refund'])
            ->middleware('can:orders.refund')
            ->name('orders.refund');

        Route::middleware('can:customers.view')->group(function (): void {
            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('/customers/{user}', [CustomerController::class, 'show'])->name('customers.show');
        });
        Route::patch('/customers/{user}/status', [CustomerController::class, 'status'])
            ->middleware('can:customers.manage')
            ->name('customers.status');

        Route::get('/products/lookup', [ProductController::class, 'lookup'])
            ->middleware(['can:products.view', 'throttle:admin-product-lookup'])
            ->name('products.lookup');
        Route::get('/products/generate-sku', [ProductController::class, 'generateSku'])
            ->middleware(['can:products.manage', 'throttle:30,1'])
            ->name('products.generate-sku');
        Route::get('/products/generate-slug', [ProductController::class, 'generateSlug'])
            ->middleware(['can:products.manage', 'throttle:30,1'])
            ->name('products.generate-slug');
        Route::get('/products/ygoprodeck/search', [YgoProDeckController::class, 'search'])
            ->middleware(['can:cards.manage', 'throttle:20,1'])
            ->name('products.ygoprodeck.search');
        Route::post('/products/ygoprodeck/stage', [YgoProDeckController::class, 'stage'])
            ->middleware(['can:cards.manage', 'throttle:20,1'])
            ->name('products.ygoprodeck.stage');
        Route::get('/products/export', [ProductController::class, 'export'])->middleware('can:products.view')->name('products.export');
        Route::get('/products/import', [ProductImportController::class, 'index'])->middleware('can:products.manage')->name('products.import.index');
        Route::post('/products/import', [ProductImportController::class, 'store'])->middleware('can:products.manage')->name('products.import.store');
        Route::get('/imports', [ImportController::class, 'index'])->middleware('can:products.manage')->name('imports.index');
        Route::get('/imports/{import:ulid}/errors', [ImportController::class, 'errors'])->middleware('can:products.manage')->name('imports.errors');
        Route::post('/products/bulk', [ProductController::class, 'bulk'])->middleware('can:products.manage')->name('products.bulk');
        Route::middleware('can:products.bulk_create')->group(function (): void {
            Route::get('/products/bulk-create', [ProductBulkCreateController::class, 'create'])->name('products.bulk_create');
            Route::post('/products/bulk-create', [ProductBulkCreateController::class, 'store'])->name('products.bulk_create.store');
        });
        Route::post('/products/{product}/restore', [ProductController::class, 'restore'])->middleware('can:products.manage')->name('products.restore');
        Route::post('/products/{product}/stock', [ProductController::class, 'stock'])->middleware('can:inventory.manage')->name('products.stock');
        Route::post('/products/{product}/images', [ProductImageController::class, 'store'])->middleware('can:products.manage')->name('products.images.store');
        Route::patch('/products/{product}/images/{image}', [ProductImageController::class, 'update'])->middleware('can:products.manage')->name('products.images.update');
        Route::delete('/products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->middleware('can:products.manage')->name('products.images.destroy');
        Route::resource('products', ProductController::class)->middlewareFor(['index', 'show'], 'can:products.view')->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:products.manage');

        Route::middleware('can:cards.manage')->group(function (): void {
            Route::post('/cards/bulk-delete', [CardController::class, 'bulkDelete'])->name('cards.bulk-delete');
            Route::resource('cards', CardController::class);
            Route::get('/card-imports', [CardImportController::class, 'index'])->name('card-imports.index');
            Route::post('/card-imports', [CardImportController::class, 'store'])->name('card-imports.store');
            Route::post('/cards/{card}/printings', [CardController::class, 'storePrinting'])->name('cards.printings.store');
            Route::patch('/cards/{card}/printings/{printing}', [CardController::class, 'updatePrinting'])->name('cards.printings.update');
            Route::delete('/cards/{card}/printings/{printing}', [CardController::class, 'destroyPrinting'])->name('cards.printings.destroy');
            Route::resource('card-sets', CardSetController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('/card-sets/sync', [CardSetController::class, 'sync'])->name('card-sets.sync');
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

        Route::middleware('can:marketing.manage')->group(function (): void {
            Route::resource('coupons', CouponController::class);
            Route::resource('banners', BannerController::class)->except(['show']);
            Route::resource('homepage-sections', HomepageSectionController::class)->except(['show']);
        });

        Route::middleware('can:content.manage')->group(function (): void {
            Route::resource('pages', PageController::class)->except(['show']);
            Route::get('/contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
            Route::get('/contact-messages/{contactMessage}', [ContactMessageController::class, 'show'])->name('contact-messages.show');
            Route::post('/contact-messages/{contactMessage}/read', [ContactMessageController::class, 'read'])->name('contact-messages.read');
            Route::patch('/contact-messages/{contactMessage}', [ContactMessageController::class, 'update'])->name('contact-messages.update');
        });

        Route::middleware('can:settings.view_any')->group(function (): void {
            Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::get('/settings/oauth', [OAuthSettingsController::class, 'edit'])->middleware('can:settings.manage')->name('settings.oauth.edit');
            Route::patch('/settings/oauth/{provider}', [OAuthSettingsController::class, 'update'])->middleware('can:settings.manage')->name('settings.oauth.update');
            Route::post('/settings/zr-express/verify', [SettingsController::class, 'verifyZRExpress'])->middleware('can:settings.manage')->name('settings.zr-express.verify');
            Route::post('/settings/zr-express/sync-territories', [SettingsController::class, 'syncZRExpressTerritories'])->middleware('can:settings.manage')->name('settings.zr-express.sync-territories');
        });

        Route::middleware('can:settings.manage')->group(function (): void {
            Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
            Route::patch('/payment-methods', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
        });

        Route::middleware('can:shipping.manage')->group(function (): void {
            Route::resource('shipping-methods', ShippingMethodController::class)->except(['show']);
        });

        Route::middleware('can:users.manage')->group(function (): void {
            Route::resource('users', UserController::class);
        });

        Route::middleware('can:roles.manage')->group(function (): void {
            Route::resource('roles', RoleController::class)->except(['show']);
        });

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->middleware('can:activity.view')
            ->name('activity-logs.index');

        Route::get('/reports', [ReportController::class, 'index'])
            ->middleware('can:reports.view')
            ->name('reports.index');
    });
