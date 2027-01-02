<?php

namespace App\Services\OAuth;

use App\Models\OAuthAccount;
use App\Models\User;
use App\Services\Content\StoreSettingService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OAuthService
{
    /** @var array<string, class-string<OAuthProvider>> */
    private const PROVIDERS = [
        'google' => GoogleOAuthProvider::class,
        'facebook' => FacebookOAuthProvider::class,
        'tiktok' => TikTokOAuthProvider::class,
    ];

    /** @return list<string> */
    public function enabledProviders(): array
    {
        return array_values(array_filter(array_keys(self::PROVIDERS), function (string $provider): bool {
            try {
                $this->provider($provider);

                return true;
            } catch (InvalidArgumentException) {
                return false;
            }
        }));
    }

    public function provider(string $name): OAuthProvider
    {
        if (! isset(self::PROVIDERS[$name]) || ! app(StoreSettingService::class)->get("oauth.{$name}.enabled", false)) {
            throw new InvalidArgumentException('This sign-in provider is unavailable.');
        }

        $id = app(StoreSettingService::class)->get("oauth.{$name}.client_id");
        $secret = $this->secret($name);
        if (! is_string($id) || $id === '' || $secret === null || $secret === '') {
            throw new InvalidArgumentException('This sign-in provider is unavailable.');
        }

        $class = self::PROVIDERS[$name];

        return new $class($id, $secret);
    }

    public function saveProvider(string $name, bool $enabled, string $clientId, ?string $clientSecret): void
    {
        if (! isset(self::PROVIDERS[$name])) {
            throw new InvalidArgumentException('Unknown provider.');
        }
        $settings = app(StoreSettingService::class);
        $settings->set("oauth.{$name}.enabled", $enabled, 'bool', 'oauth');
        $settings->set("oauth.{$name}.client_id", $clientId, 'string', 'oauth');
        if ($clientSecret !== null && $clientSecret !== '') {
            $settings->set("oauth.{$name}.client_secret", Crypt::encryptString($clientSecret), 'string', 'oauth');
        }
    }

    /** @param array{name: string, email: string, subject: string, verified: bool} $profile */
    public function resolveUser(string $provider, array $profile): User
    {
        if ($profile['subject'] === '' || ! filter_var($profile['email'], FILTER_VALIDATE_EMAIL) || ! $profile['verified']) {
            throw new InvalidArgumentException('The provider did not return a verified email address.');
        }

        return DB::transaction(function () use ($provider, $profile): User {
            $account = OAuthAccount::query()->where('provider', $provider)->where('provider_subject_id', $profile['subject'])->first();
            if ($account !== null) {
                return $account->user;
            }

            $user = User::query()->where('email', Str::lower($profile['email']))->first();
            if ($user?->isStaff()) {
                throw new InvalidArgumentException('Staff accounts cannot sign in through customer OAuth.');
            }
            if ($user !== null && $user->email_verified_at === null) {
                throw new InvalidArgumentException('The local account email must be verified before it can be linked.');
            }
            if ($user === null) {
                $user = User::query()->create([
                    'name' => $profile['name'] !== '' ? $profile['name'] : $profile['email'],
                    'email' => Str::lower($profile['email']),
                    'email_verified_at' => now(),
                    'password' => Str::random(64),
                    'is_active' => true,
                    'is_oauth_user' => true,
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
                $user->assignRole('customer');
            }

            OAuthAccount::query()->create([
                'user_id' => $user->getKey(), 'provider' => $provider,
                'provider_subject_id' => $profile['subject'], 'email' => Str::lower($profile['email']),
            ]);

            return $user;
        });
    }

    private function secret(string $provider): ?string
    {
        $raw = app(StoreSettingService::class)->get("oauth.{$provider}.client_secret");
        if (! is_string($raw) || $raw === '') {
            return null;
        }
        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            return null;
        }
    }
}
