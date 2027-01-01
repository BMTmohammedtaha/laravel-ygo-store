<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Content\StoreSettingService;
use App\Services\OAuth\OAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;

class OAuthSettingsController extends Controller
{
    private const PROVIDERS = ['google', 'facebook', 'tiktok'];

    public function edit(OAuthService $oauth): Response
    {
        $settings = app(StoreSettingService::class);
        $providers = [];
        foreach (self::PROVIDERS as $provider) {
            $secret = $settings->get("oauth.{$provider}.client_secret");
            $hasSecret = false;
            $masked = '';
            if (is_string($secret) && $secret !== '') {
                try {
                    $plain = Crypt::decryptString($secret);
                    $hasSecret = $plain !== '';
                    $masked = $hasSecret ? '••••'.substr($plain, -4) : '';
                } catch (\Throwable) { /* Invalid legacy ciphertext is treated as unset. */
                }
            }
            $providers[$provider] = [
                'enabled' => (bool) $settings->get("oauth.{$provider}.enabled", false),
                'client_id' => (string) $settings->get("oauth.{$provider}.client_id", ''),
                'has_secret' => $hasSecret,
                'masked_secret' => $masked,
                'redirect_uri' => route('login.oauth.callback', $provider),
            ];
        }

        return Inertia::render('admin/settings/oauth', ['providers' => $providers]);
    }

    public function update(Request $request, string $provider, OAuthService $oauth): RedirectResponse
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:2000'],
        ]);
        $settings = app(StoreSettingService::class);
        $clientId = trim((string) ($data['client_id'] ?? ''));
        $secretInput = trim((string) ($data['client_secret'] ?? ''));
        $existingSecret = $settings->get("oauth.{$provider}.client_secret");
        $hasSecret = is_string($existingSecret) && $existingSecret !== '';
        if ($hasSecret) {
            try {
                $hasSecret = Crypt::decryptString($existingSecret) !== '';
            } catch (\Throwable) {
                $hasSecret = false;
            }
        }
        if ($data['enabled'] && ($clientId === '' || ($secretInput === '' && ! $hasSecret))) {
            return back()->withErrors(['client_secret' => 'A client ID and client secret are required to enable this provider.']);
        }
        $oauth->saveProvider($provider, (bool) $data['enabled'], $clientId, $secretInput !== '' ? $secretInput : null);

        return back()->with('status', ucfirst($provider).' OAuth settings saved.');
    }
}
