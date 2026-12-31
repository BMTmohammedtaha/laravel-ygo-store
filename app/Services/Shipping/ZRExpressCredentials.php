<?php

namespace App\Services\Shipping;

use App\Services\Content\StoreSettingService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class ZRExpressCredentials
{
    public function __construct(private readonly StoreSettingService $settings) {}

    /** @return array{api_key: string|null, tenant_id: string|null} */
    public function get(): array
    {
        return [
            'api_key' => $this->decrypt($this->settings->get('zr_express.api_key')),
            'tenant_id' => $this->decrypt($this->settings->get('zr_express.tenant_id')),
        ];
    }

    /** @param array{api_key?: string|null, tenant_id?: string|null} $credentials */
    public function save(array $credentials, bool $clear = false): void
    {
        $updates = $this->updates($credentials, $clear);
        if ($updates !== []) {
            $this->settings->setMany($updates);
        }
    }

    /** @param array{api_key?: string|null, tenant_id?: string|null} $credentials
     *  @return array<string, string>
     */
    public function updates(array $credentials, bool $clear = false): array
    {
        if ($clear) {
            return [
                'zr_express.api_key' => '',
                'zr_express.bearer_token' => '',
                'zr_express.tenant_id' => '',
            ];
        }

        $updates = [];
        foreach (['api_key', 'tenant_id'] as $name) {
            $value = trim((string) ($credentials[$name] ?? ''));
            if ($value !== '') {
                $updates['zr_express.'.$name] = Crypt::encryptString($value);
            }
        }

        return $updates;
    }

    public function configured(): bool
    {
        $credentials = $this->get();

        return $credentials['api_key'] !== null
            && $credentials['tenant_id'] !== null;
    }

    private function decrypt(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }
}
