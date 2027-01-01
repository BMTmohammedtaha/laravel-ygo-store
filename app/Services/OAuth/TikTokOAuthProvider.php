<?php

namespace App\Services\OAuth;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TikTokOAuthProvider extends AbstractOAuthProvider
{
    protected function authorizeEndpoint(): string
    {
        return 'https://www.tiktok.com/v2/auth/authorize/';
    }

    protected function tokenEndpoint(): string
    {
        return 'https://open.tiktokapis.com/v2/oauth/token/';
    }

    protected function profileEndpoint(): string
    {
        return 'https://open.tiktokapis.com/v2/user/info/?fields=open_id,display_name';
    }

    protected function scopes(): string
    {
        return 'user.info.basic';
    }

    public function authorizationUrl(string $state, string $nonce, string $redirectUri): string
    {
        return $this->authorizeEndpoint().'?'.http_build_query([
            'client_key' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $this->scopes(),
            'state' => $state,
            'nonce' => $nonce,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function profile(string $code, string $redirectUri, string $nonce): array
    {
        $response = Http::asForm()->acceptJson()->post($this->tokenEndpoint(), [
            'client_key' => $this->clientId, 'client_secret' => $this->clientSecret,
            'code' => $code, 'grant_type' => 'authorization_code', 'redirect_uri' => $redirectUri,
        ])->throw()->json();
        $token = is_array($response) ? ($response['access_token'] ?? null) : null;
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Provider authorization failed.');
        }
        $data = Http::withToken($token)->acceptJson()->get($this->profileEndpoint())->throw()->json('data.user');
        if (! is_array($data)) {
            throw new RuntimeException('Provider profile is unavailable.');
        }

        return $this->normalize($data);
    }

    /** @param array<string, mixed> $profile */
    protected function normalize(array $profile): array
    {
        return ['name' => (string) ($profile['display_name'] ?? 'Customer'), 'email' => '', 'subject' => (string) ($profile['open_id'] ?? ''), 'verified' => false];
    }
}
