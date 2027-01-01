<?php

namespace App\Services\OAuth;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FacebookOAuthProvider extends AbstractOAuthProvider
{
    protected function authorizeEndpoint(): string
    {
        return 'https://www.facebook.com/v27.0/dialog/oauth';
    }

    protected function tokenEndpoint(): string
    {
        return 'https://graph.facebook.com/v27.0/oauth/access_token';
    }

    protected function profileEndpoint(): string
    {
        return 'https://graph.facebook.com/v27.0/me?fields=id,name,email';
    }

    protected function scopes(): string
    {
        return 'email public_profile';
    }

    public function profile(string $code, string $redirectUri, string $nonce): array
    {
        $response = Http::acceptJson()->get($this->tokenEndpoint(), [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ])->throw()->json();
        $token = is_array($response) ? ($response['access_token'] ?? null) : null;
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Provider authorization failed.');
        }

        $profile = Http::withToken($token)->acceptJson()->get($this->profileEndpoint())->throw()->json();
        if (! is_array($profile)) {
            throw new RuntimeException('Provider profile is unavailable.');
        }

        return $this->normalize($profile);
    }

    /** @param array<string, mixed> $profile */
    protected function normalize(array $profile): array
    {
        return ['name' => (string) ($profile['name'] ?? $profile['email'] ?? ''), 'email' => (string) ($profile['email'] ?? ''), 'subject' => (string) ($profile['id'] ?? ''), 'verified' => isset($profile['email'])];
    }
}
