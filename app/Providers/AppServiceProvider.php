<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\HomepageSection;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Observers\BannerObserver;
use App\Observers\HomepageSectionObserver;
use App\Observers\InventoryMovementObserver;
use App\Observers\OrderObserver;
use App\Observers\PageObserver;
use App\Observers\ProductCategoryObserver;
use App\Observers\ProductObserver;
use App\Policies\OrderPolicy;
use App\Support\PermissionCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());
        Page::observe(PageObserver::class);
        Product::observe(ProductObserver::class);
        ProductCategory::observe(ProductCategoryObserver::class);
        Order::observe(OrderObserver::class);
        InventoryMovement::observe(InventoryMovementObserver::class);
        Banner::observe(BannerObserver::class);
        HomepageSection::observe(HomepageSectionObserver::class);
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Gate::policy(Order::class, OrderPolicy::class);

        Gate::define('settings.view_any', fn (User $user): bool => $user->hasPermission('settings.manage') || $user->hasPermission('tax.manage'));

        RateLimiter::for('checkout', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('contact', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('search-suggestions', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('admin-product-lookup', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->isAdmin()) {
                return true;
            }

            return PermissionCatalog::contains($ability)
                ? $user->hasPermission($ability)
                : null;
        });

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
