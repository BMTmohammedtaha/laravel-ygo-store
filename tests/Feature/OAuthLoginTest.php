<?php

namespace Tests\Feature;

use App\Models\OAuthAccount;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\Content\StoreSettingService;
use App\Services\OAuth\OAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OAuthLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_enabled_provider_starts_a_state_protected_flow(): void
    {
        app(OAuthService::class)->saveProvider('google', true, 'client-id', 'client-secret');
        $response = $this->get(route('login.oauth.start', 'google'));
        $response->assertRedirect();
        $query = [];
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('client-id', $query['client_id']);
        $this->assertNotEmpty($query['state']);
        $this->assertNotEmpty($query['nonce']);
    }

    public function test_tiktok_authorization_uses_the_provider_client_key_parameter(): void
    {
        app(OAuthService::class)->saveProvider('tiktok', true, 'tiktok-key', 'client-secret');
        $response = $this->get(route('login.oauth.start', 'tiktok'));
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('tiktok-key', $query['client_key']);
        $this->assertArrayNotHasKey('client_id', $query);
    }

    public function test_client_secret_is_encrypted_and_disabled_provider_does_not_start(): void
    {
        app(OAuthService::class)->saveProvider('google', true, 'client-id', 'top-secret');
        $stored = StoreSetting::query()->where('key', 'oauth.google.client_secret')->value('value');
        $this->assertIsString($stored);
        $this->assertStringNotContainsString('top-secret', $stored);
        $this->assertSame('top-secret', Crypt::decryptString($stored));

        app(OAuthService::class)->saveProvider('google', false, 'client-id', null);
        $this->get(route('login.oauth.start', 'google'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('oauthError', 'This sign-in provider is currently unavailable.'));
    }

    public function test_admin_can_view_masked_provider_settings_and_save_credentials(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');
        app(OAuthService::class)->saveProvider('google', true, 'old-id', 'old-secret');

        $this->actingAs($admin)->get(route('admin.settings.oauth.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/settings/oauth')
                ->where('providers.google.masked_secret', '••••cret')
                ->missing('providers.google.client_secret'));

        $this->patch(route('admin.settings.oauth.update', 'google'), [
            'enabled' => true,
            'client_id' => 'new-id',
            'client_secret' => 'new-secret',
        ])->assertSessionHasNoErrors();
        $this->assertSame('new-id', app(StoreSettingService::class)->get('oauth.google.client_id'));
        $this->assertSame('new-secret', Crypt::decryptString((string) StoreSetting::query()->where('key', 'oauth.google.client_secret')->value('value')));
    }

    public function test_google_callback_creates_customer_and_links_verified_email(): void
    {
        app(OAuthService::class)->saveProvider('google', true, 'client-id', 'client-secret');
        $this->get(route('login.oauth.start', 'google'));
        $state = session('oauth.google.state');
        $nonce = session('oauth.google.nonce');
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-token', 'id_token' => $this->googleIdToken($nonce)]),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response(['sub' => 'google-subject', 'name' => 'Customer Name', 'email' => 'customer@example.com', 'email_verified' => true]),
        ]);
        $profile = app(OAuthService::class)->provider('google')->profile('auth-code', route('login.oauth.callback', 'google'), $nonce);
        $this->assertSame('google-subject', $profile['subject']);

        $this->get(route('login.oauth.callback', ['provider' => 'google', 'state' => $state, 'code' => 'auth-code']))
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $user = User::query()->where('email', 'customer@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));
        $this->assertTrue($user->is_oauth_user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('oauth_accounts', ['user_id' => $user->id, 'provider' => 'google', 'provider_subject_id' => 'google-subject']);

        $linkedAgain = app(OAuthService::class)->resolveUser('google', $profile);
        $this->assertSame($user->id, $linkedAgain->id);
        $this->assertSame(1, User::query()->where('email', 'customer@example.com')->count());
        $this->assertSame(1, OAuthAccount::query()->count());
    }

    public function test_google_callback_rejects_an_id_token_with_a_mismatched_nonce(): void
    {
        app(OAuthService::class)->saveProvider('google', true, 'client-id', 'client-secret');
        $this->get(route('login.oauth.start', 'google'));
        $state = session('oauth.google.state');
        $nonce = session('oauth.google.nonce');
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-token', 'id_token' => $this->googleIdToken('wrong-nonce')]),
        ]);
        $this->get(route('login.oauth.callback', ['provider' => 'google', 'state' => $state, 'code' => 'auth-code']))
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame('', $nonce);
    }

    public function test_callback_rejects_invalid_state_without_authenticating(): void
    {
        app(OAuthService::class)->saveProvider('google', true, 'client-id', 'client-secret');
        $this->get(route('login.oauth.start', 'google'));
        $this->get(route('login.oauth.callback', ['provider' => 'google', 'state' => 'wrong', 'code' => 'auth-code']))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tiktok_collects_and_verifies_email_before_finishing_account_creation(): void
    {
        Notification::fake();
        app(OAuthService::class)->saveProvider('tiktok', true, 'client-key', 'client-secret');
        $this->get(route('login.oauth.start', 'tiktok'));
        $state = session('oauth.tiktok.state');
        Http::fake([
            'open.tiktokapis.com/v2/oauth/token/' => Http::response(['access_token' => 'access-token']),
            'open.tiktokapis.com/v2/user/info/*' => Http::response(['data' => ['user' => ['open_id' => 'tiktok-subject', 'display_name' => 'TikTok Customer']]]),
        ]);

        $this->get(route('login.oauth.callback', ['provider' => 'tiktok', 'state' => $state, 'code' => 'auth-code']))
            ->assertRedirect(route('login.oauth.complete-email'));
        $this->post(route('login.oauth.store-email'), ['email' => 'tiktok@example.com'])
            ->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'tiktok@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->is_oauth_user);
        $this->assertTrue($user->hasRole('customer'));
        $this->assertDatabaseHas('oauth_accounts', ['provider' => 'tiktok', 'provider_subject_id' => 'tiktok-subject']);
    }

    private function googleIdToken(string $nonce): string
    {
        $payload = base64_encode(json_encode([
            'nonce' => $nonce,
            'aud' => 'client-id',
            'iss' => 'https://accounts.google.com',
            'exp' => time() + 3600,
            'email_verified' => true,
        ], JSON_THROW_ON_ERROR));
        $payload = rtrim(strtr($payload, '+/', '-_'), '=');

        return 'e30.'.$payload.'.signature';
    }
}
