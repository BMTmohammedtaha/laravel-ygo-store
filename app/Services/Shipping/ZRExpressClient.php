<?php

namespace App\Services\Shipping;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ZRExpressClient
{
    public function __construct(private readonly ZRExpressCredentials $credentials) {}

    /** @return array<string, mixed> */
    public function rate(string $territoryId): array
    {
        $rate = $this->rateOrNull($territoryId);

        if ($rate === null) {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'ZR Express does not offer a rate for this destination.',
            ]);
        }

        return $rate;
    }

    /** @return array<string, mixed>|null */
    public function rateOrNull(string $territoryId): ?array
    {
        abort_unless(Str::isUuid($territoryId), 422);
        $response = $this->request()->get('/delivery-pricing/rates/'.$territoryId);

        if ($response->status() === 404) {
            return null;
        }

        $response->throw();
        $payload = $response->json();
        if (! is_array($payload) || ! is_array($payload['deliveryPrices'] ?? null)) {
            throw new RuntimeException('ZR Express returned an invalid delivery rate response.');
        }

        return $payload;
    }

    public function verifyCredentials(): bool
    {
        $response = $this->request()->post('/territories/search', [
            'pageNumber' => 1,
            'pageSize' => 1,
            'includeUnavailable' => true,
        ]);

        return $response->successful();
    }

    /** @return array{items: list<array<string, mixed>>, has_next: bool} */
    public function territories(int $pageNumber): array
    {
        $response = $this->request()->post('/territories/search', [
            'pageNumber' => $pageNumber,
            'pageSize' => 1000,
            'includeUnavailable' => true,
        ])->throw();
        $payload = $response->json();
        if (! is_array($payload) || ! is_array($payload['items'] ?? null)) {
            throw new RuntimeException('ZR Express returned an invalid territory response.');
        }

        $items = [];
        foreach ($payload['items'] as $item) {
            if (! is_array($item)) {
                throw new RuntimeException('ZR Express returned an invalid territory response.');
            }

            $row = [];
            foreach ($item as $key => $value) {
                if (is_string($key)) {
                    $row[$key] = $value;
                }
            }
            $items[] = $row;
        }

        return [
            'items' => $items,
            'has_next' => (bool) ($payload['hasNext'] ?? false),
        ];
    }

    /** @return array<string, mixed> */
    public function track(string $trackingNumber): array
    {
        $response = $this->request()->get('/parcels/'.rawurlencode($trackingNumber));
        $response->throw();
        $payload = $response->json();

        if (! is_array($payload) || ! is_array($payload['state'] ?? null)) {
            throw new RuntimeException('ZR Express returned an invalid parcel tracking response.');
        }

        return $payload;
    }

    private function request(): PendingRequest
    {
        $credentials = $this->credentials->get();
        if (! $this->credentials->configured()) {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'ZR Express is not configured. Choose another shipping method or contact the store.',
            ]);
        }

        return Http::baseUrl('https://api.zrexpress.app/api/v1')
            ->acceptJson()
            ->asJson()
            ->timeout(10)
            ->withHeaders([
                'X-Api-Key' => $credentials['api_key'],
                'X-Tenant' => $credentials['tenant_id'],
            ]);
    }
}
