<?php

namespace App\Services\OAuth;

use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class AbstractOAuthProvider implements OAuthProvider
{
    public function __construct(protected string $clientId, protected string $clientSecret) {}

    abstract protected function authorizeEndpoint(): string;

    abstract protected function tokenEndpoint(): string;

    abstract protected function profileEndpoint(): string;

    abstract protected function scopes(): string;

    /** @param array<string, mixed> $profile
     * @return array{name: string, email: string, subject: string, verified: bool}
     */
    abstract protected function normalize(array $profile): array;

    /** @param array<string, mixed> $tokens */
    protected function validateTokenResponse(array $tokens, string $nonce): void {}

    public function authorizationUrl(string $state, string $nonce, string $redirectUri): string
    {
        return $this->authorizeEndpoint().'?'.http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $this->scopes(),
            'state' => $state,
            'nonce' => $nonce,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function profile(string $code, string $redirectUri, string $nonce): array
    {
        $tokens = Http::asForm()->acceptJson()->post($this->tokenEndpoint(), [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
        ])->throw()->json();

        if (! is_array($tokens)) {
            throw new RuntimeException('Provider authorization failed.');
        }
        $this->validateTokenResponse($tokens, $nonce);
        $token = $tokens['access_token'] ?? null;

        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Provider authorization failed.');
        }

        $profile = Http::withToken($token)->acceptJson()->get($this->profileEndpoint())->throw()->json();
        if (! is_array($profile)) {
            throw new RuntimeException('Provider profile is unavailable.');
        }

        return $this->normalize($profile);
    }
}
