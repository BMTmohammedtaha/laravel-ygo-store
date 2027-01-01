<?php

namespace App\Services\OAuth;

use RuntimeException;

class GoogleOAuthProvider extends AbstractOAuthProvider
{
    protected function authorizeEndpoint(): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth';
    }

    protected function tokenEndpoint(): string
    {
        return 'https://oauth2.googleapis.com/token';
    }

    protected function profileEndpoint(): string
    {
        return 'https://openidconnect.googleapis.com/v1/userinfo';
    }

    protected function scopes(): string
    {
        return 'openid email profile';
    }

    /** @param array<string, mixed> $tokens */
    protected function validateTokenResponse(array $tokens, string $nonce): void
    {
        $idToken = $tokens['id_token'] ?? null;
        if (! is_string($idToken)) {
            throw new RuntimeException('Provider identity token is unavailable.');
        }

        $parts = explode('.', $idToken);
        $payload = $parts[1] ?? '';
        $payload = strtr($payload, '-_', '+/');
        $decoded = base64_decode($payload.str_repeat('=', (4 - strlen($payload) % 4) % 4), true);
        $claims = is_string($decoded) ? json_decode($decoded, true) : null;
        if (! is_array($claims)
            || ! is_string($claims['nonce'] ?? null)
            || ! hash_equals($nonce, $claims['nonce'])
            || ($claims['aud'] ?? null) !== $this->clientId
            || ! in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            || ! is_numeric($claims['exp'] ?? null)
            || (int) $claims['exp'] <= time()
            || ($claims['email_verified'] ?? false) !== true
        ) {
            throw new RuntimeException('Provider identity could not be verified.');
        }
    }

    /** @param array<string, mixed> $profile */
    protected function normalize(array $profile): array
    {
        return ['name' => (string) ($profile['name'] ?? $profile['email'] ?? ''), 'email' => (string) ($profile['email'] ?? ''), 'subject' => (string) ($profile['sub'] ?? ''), 'verified' => ($profile['email_verified'] ?? false) === true];
    }
}
