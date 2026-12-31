<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Services\Content\StoreSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SharedInertiaPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_props_are_shared_with_existing_pages_alongside_legacy_props(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('storefront/home')
            ->where('name', config('app.name'))
            ->where('store.name', config('app.name'))
            ->where('store.currency.code', 'USD')
            ->where('store.currency.symbol', '$')
            ->where('store.currency.locale', 'en_US')
            ->where('store.tax.enabled', false)
            ->where('auth.user', null)
            ->where('sidebarOpen', true)
            ->where('currentTeam', null)
            ->has('teams', 0),
        );
    }

    public function test_store_props_reflect_updated_settings(): void
    {
        StoreSetting::query()->create([
            'key' => 'currency.code',
            'value' => 'EUR',
            'type' => 'string',
            'group' => 'currency',
        ]);
        app(StoreSettingService::class)->flush();

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('store.currency.code', 'EUR'),
        );
    }
}
