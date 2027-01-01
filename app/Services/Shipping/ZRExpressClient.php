<?php

namespace App\Services\Shipping;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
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
        $this->throwProviderFailure($response, 'tracking lookup');
        $payload = $response->json();

        if (! is_array($payload) || ! is_array($payload['state'] ?? null)) {
            throw new RuntimeException('ZR Express returned an invalid parcel tracking response. Local shipment data was not changed.');
        }

        return $payload;
    }

    /** @param array<string, mixed> $payload
     * @return array{parcel_id: string, tracking_number: string}
     */
    public function createParcel(array $payload): array
    {
        $request = $this->request();
        try {
            $response = $request->post('/parcels', $payload);
        } catch (\Throwable $exception) {
            throw new ZRExpressBookingRecoveryException(
                '',
                'ZR Express did not confirm whether it accepted the parcel. Retry the booking action to reconcile the same order reference before creating a manual shipment.',
                $exception,
            );
        }
        $this->throwProviderFailure($response, 'parcel creation');
        $created = $response->json();

        if (! is_array($created) || ! is_string($created['id'] ?? null) || ! Str::isUuid($created['id'])) {
            throw new ZRExpressBookingRecoveryException(
                is_array($created) && is_string($created['id'] ?? null) ? $created['id'] : '',
                'ZR Express accepted the parcel but returned an invalid parcel identifier. Retry the booking action to reconcile the same order reference.',
            );
        }

        try {
            $parcel = $this->track($created['id']);
        } catch (\Throwable $exception) {
            throw new ZRExpressBookingRecoveryException(
                $created['id'],
                'ZR Express accepted the parcel, but its tracking reference could not be loaded. Retry the booking action to reconcile the same order reference.',
                $exception,
            );
        }
        $trackingNumber = $parcel['trackingNumber'] ?? null;

        if (! is_string($trackingNumber) || trim($trackingNumber) === '') {
            throw new ZRExpressBookingRecoveryException(
                $created['id'],
                'ZR Express accepted the parcel, but its tracking reference could not be loaded. Retry the booking action to reconcile the same order reference.',
            );
        }

        return ['parcel_id' => $created['id'], 'tracking_number' => trim($trackingNumber)];
    }

    /** @return array{parcel_id: string, tracking_number: string}|null */
    public function findParcelByExternalId(string $externalId): ?array
    {
        $response = $this->request()->post('/parcels/search', [
            'pageNumber' => 1,
            'pageSize' => 2,
            'advancedFilter' => [
                'logic' => 'and',
                'filters' => [[
                    'field' => 'externalId',
                    'operator' => 'eq',
                    'value' => $externalId,
                ]],
            ],
        ]);
        $this->throwProviderFailure($response, 'parcel reconciliation lookup');
        $payload = $response->json();
        $items = is_array($payload) ? ($payload['items'] ?? null) : null;

        if (! is_array($items)) {
            throw new RuntimeException('ZR Express returned an invalid parcel search response.');
        }

        if ($items === []) {
            return null;
        }

        if (count($items) !== 1 || ! is_array($items[0]) || ! is_string($items[0]['id'] ?? null) || ! Str::isUuid($items[0]['id'])) {
            throw new RuntimeException('ZR Express returned an ambiguous external order reference. Contact support before retrying.');
        }

        $parcelId = $items[0]['id'];
        try {
            $parcel = $this->track($parcelId);
        } catch (\Throwable $exception) {
            throw new ZRExpressBookingRecoveryException(
                $parcelId,
                'ZR Express found the parcel, but its tracking reference could not be loaded. Retry the booking action to reconcile the same order reference.',
                $exception,
            );
        }
        $trackingNumber = $parcel['trackingNumber'] ?? null;

        if (! is_string($trackingNumber) || trim($trackingNumber) === '') {
            throw new ZRExpressBookingRecoveryException(
                $parcelId,
                'ZR Express found the parcel, but its tracking reference could not be loaded. Retry the booking action to reconcile the same order reference.',
            );
        }

        return ['parcel_id' => $parcelId, 'tracking_number' => trim($trackingNumber)];
    }

    private function throwProviderFailure(Response $response, string $operation): void
    {
        if ($response->successful()) {
            return;
        }

        $status = $response->status();
        $message = match (true) {
            in_array($status, [401, 403], true) => 'ZR Express credentials or permissions were rejected.',
            $status === 404 => 'ZR Express could not find the requested parcel.',
            $status === 400 || $status === 422 => 'ZR Express rejected the parcel data. Review the order destination and booking amount.',
            $status >= 500 => 'ZR Express is temporarily unavailable. Check the order reference before retrying.',
            default => 'ZR Express '.$operation.' failed (HTTP '.$status.'). Check the order reference before retrying.',
        };

        throw new RuntimeException($message);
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
