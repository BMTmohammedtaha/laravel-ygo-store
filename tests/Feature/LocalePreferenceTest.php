<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use App\Services\Content\StoreSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocalePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_locale_switch_is_saved_to_session_and_shared_with_inertia(): void
    {
        $this->post(route('locale.update'), ['locale' => 'fr'])->assertRedirect();

        $this->assertSame('fr', session('locale'));
        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'fr')
            ->where('direction', 'ltr'),
        );
    }

    public function test_authenticated_locale_switch_is_persisted_on_the_user(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)->post(route('locale.update'), ['locale' => 'ar'])->assertRedirect();

        $this->assertSame('ar', $user->fresh()->locale);
        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'ar')
            ->where('direction', 'rtl'),
        );
    }

    public function test_invalid_locale_is_rejected_and_arabic_document_direction_is_rendered(): void
    {
        $this->from(route('home'))->post(route('locale.update'), ['locale' => 'de'])->assertSessionHasErrors('locale');

        $this->withSession(['locale' => 'ar'])->get(route('home'))
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false);
    }

    public function test_authenticated_preference_takes_precedence_over_guest_session(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $this->actingAs($user)->withSession(['locale' => 'ar'])->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'fr')->where('direction', 'ltr'));
    }

    public function test_configured_store_locale_is_used_when_user_and_session_have_no_choice(): void
    {
        StoreSetting::query()->updateOrCreate(['key' => 'store.default_locale'], [
            'value' => 'fr',
            'type' => 'string',
            'group' => 'general',
        ]);
        app(StoreSettingService::class)->flush();

        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'fr')
            ->where('direction', 'ltr'),
        );
    }
}
