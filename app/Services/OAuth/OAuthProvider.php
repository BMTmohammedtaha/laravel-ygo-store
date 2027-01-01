<?php

namespace App\Services\OAuth;

interface OAuthProvider
{
    public function authorizationUrl(string $state, string $nonce, string $redirectUri): string;

    /** @return array{name: string, email: string, subject: string, verified: bool} */
    public function profile(string $code, string $redirectUri, string $nonce): array;
}
