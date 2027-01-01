<?php

namespace App\Actions\Orders;

use App\Enums\AddressType;
use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\Baladiya;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Orders\ShipmentService;
use App\Services\Shipping\ZRExpressBookingRecoveryException;
use App\Services\Shipping\ZRExpressClient;
use App\Support\Money;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class CreateZrExpressShipment
{
    public function __construct(
        private readonly ZRExpressClient $client,
        private readonly ShipmentService $shipments,
        private readonly ActivityLogger $activityLog,
    ) {}

    /** @param array<string, mixed> $input */
    public function handle(Order $order, array $input, ?User $actor = null): Shipment
    {
        $validated = Validator::make($input, [
            'amount' => ['required', 'numeric', 'gt:0', 'max:150000'],
        ])->validate();

        try {
            $amountCents = Money::parseToCents((string) $validated['amount']);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount with no more than two decimal places.']);
        }

        if ($amountCents < 1 || $amountCents > 15_000_000) {
            throw ValidationException::withMessages(['amount' => 'The ZR Express amount must be between 0.01 and 150,000 DZD.']);
        }

        if (strtoupper($order->currency) !== 'DZD') {
            throw ValidationException::withMessages(['order' => 'ZR Express booking requires an order priced in DZD.']);
        }

        try {
            return Cache::lock('zr-express-booking:'.$order->ulid, 120)->block(5, function () use ($order, $amountCents, $actor): Shipment {
                return $this->book($order, $amountCents, $actor);
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['shipment' => 'A ZR Express booking is already in progress for this order. Wait a moment and reload before retrying.']);
        }
    }

    private function book(Order $order, int $amountCents, ?User $actor): Shipment
    {
        $order->loadMissing(['items', 'addresses', 'shipments', 'shippingMethod']);

        if ($order->shippingMethod?->code !== 'zr-express') {
            throw ValidationException::withMessages(['order' => 'This order was not placed with ZR Express.']);
        }

        $existing = $order->shipments
            ->filter(fn (Shipment $shipment): bool => strcasecmp((string) $shipment->carrier, 'ZR Express') === 0);

        if ($existing->count() > 1) {
            throw ValidationException::withMessages(['shipment' => 'Multiple ZR Express shipments already exist for this order. Reconcile them before booking again.']);
        }

        if ($existing->isNotEmpty()) {
            $trackingNumber = $existing->first()->tracking_number;
            if (! filled($trackingNumber)) {
                throw ValidationException::withMessages(['shipment' => 'A ZR Express shipment without a tracking reference already exists. Reconcile it before booking again.']);
            }

            return $existing->first();
        }

        if (! in_array($order->status, [OrderStatus::Processing, OrderStatus::Packed, OrderStatus::Shipped], true)) {
            throw ValidationException::withMessages(['order' => 'Mark the order as processing or packed before booking a shipment.']);
        }

        $payload = $this->payload($order, $amountCents);
        try {
            $providerParcel = $this->client->findParcelByExternalId($order->ulid);
        } catch (ValidationException $exception) {
            throw $this->providerValidation($exception);
        } catch (ZRExpressBookingRecoveryException $exception) {
            $this->activityLog->log('order.zr_express_booking_recovery_required', 'ZR Express found a parcel but the tracking reference could not be loaded.', $order, [
                'order_id' => $order->id,
                'external_id' => $order->ulid,
                'provider_parcel_id' => $exception->parcelId,
                'outcome' => 'provider_tracking_unavailable',
                'exception' => $exception::class,
            ]);

            throw ValidationException::withMessages(['shipment' => $exception->getMessage()]);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'shipment' => 'ZR Express could not confirm whether this order already has a parcel. No new booking was sent. Retry after the provider is reachable.',
            ]);
        }

        if ($providerParcel === null) {
            try {
                $providerParcel = $this->client->createParcel($payload);
            } catch (ValidationException $exception) {
                throw $this->providerValidation($exception);
            } catch (ZRExpressBookingRecoveryException $exception) {
                $this->activityLog->log('order.zr_express_booking_recovery_required', 'ZR Express booking outcome requires reconciliation by external order reference.', $order, [
                    'order_id' => $order->id,
                    'external_id' => $order->ulid,
                    'provider_parcel_id' => $exception->parcelId,
                    'outcome' => 'provider_acceptance_uncertain',
                    'exception' => $exception::class,
                ]);

                throw ValidationException::withMessages(['shipment' => $exception->getMessage()]);
            } catch (RuntimeException $exception) {
                throw ValidationException::withMessages(['shipment' => $exception->getMessage()]);
            } catch (Throwable) {
                $this->activityLog->log('order.zr_express_booking_recovery_required', 'ZR Express booking outcome requires reconciliation by external order reference.', $order, [
                    'order_id' => $order->id,
                    'external_id' => $order->ulid,
                    'outcome' => 'provider_acceptance_uncertain',
                ]);

                throw ValidationException::withMessages([
                    'shipment' => 'ZR Express did not confirm the booking result. Retry this booking action to reconcile the same order reference before using the manual shipment form.',
                ]);
            }
        }

        try {
            return $this->shipments->create($order, [
                'carrier' => 'ZR Express',
                'tracking_number' => $providerParcel['tracking_number'],
                'status' => ShipmentStatus::Pending->value,
            ], $actor);
        } catch (Throwable $exception) {
            $this->activityLog->log('order.zr_express_booking_recovery_required', 'ZR Express accepted a parcel but the local shipment record could not be saved.', $order, [
                'order_id' => $order->id,
                'provider_parcel_id' => $providerParcel['parcel_id'],
                'tracking_number' => $providerParcel['tracking_number'],
                'outcome' => 'local_persistence_failed',
                'exception' => $exception::class,
            ]);

            throw ValidationException::withMessages([
                'shipment' => 'ZR Express accepted the parcel, but the local shipment record was not saved. Add tracking reference '.$providerParcel['tracking_number'].' through the manual shipment form; do not book this order again.',
            ]);
        }
    }

    private function providerValidation(ValidationException $exception): ValidationException
    {
        $message = collect($exception->errors())->flatten()->first();

        return ValidationException::withMessages([
            'shipment' => is_string($message) ? $message : 'ZR Express booking is not available. Check provider configuration.',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(Order $order, int $amountCents): array
    {
        $address = $order->addresses->first(fn (OrderAddress $candidate): bool => $candidate->type === AddressType::Shipping);
        if (! $address instanceof OrderAddress) {
            throw ValidationException::withMessages(['shipment' => 'This order has no saved shipping address. Add a complete shipping address before booking.']);
        }
        if (strtoupper($address->country) !== 'DZ') {
            throw ValidationException::withMessages(['shipment' => 'ZR Express booking requires an Algerian shipping address.']);
        }

        $name = trim($address->first_name.' '.$address->last_name);
        $phone = $this->internationalPhone($address->phone ?: $order->phone);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            throw ValidationException::withMessages(['shipment' => 'The saved recipient name is missing or is not accepted by ZR Express.']);
        }

        $destination = $this->destination($order, $address);
        $deliveryType = $order->delivery_type === 'stopdesk' ? 'pickup-point' : 'home';
        $hubId = null;

        if ($deliveryType === 'pickup-point') {
            $snapshot = $order->zr_stopdesk_snapshot;
            $hubId = is_array($snapshot) ? ($snapshot['zr_hub_id'] ?? null) : null;
            if (! is_string($hubId) || ! Str::isUuid($hubId)) {
                throw ValidationException::withMessages(['shipment' => 'The selected stop desk snapshot has no valid ZR Express hub ID. Do not substitute another desk.']);
            }
        }

        $products = $order->items->map(fn ($item): array => [
            'productName' => mb_substr(trim((string) $item->product_name), 0, 200),
            'quantity' => (int) $item->quantity,
            'unitPrice' => ((int) $item->unit_price_cents) / 100,
            'stockType' => 'none',
        ])->values()->all();

        if ($products === []) {
            throw ValidationException::withMessages(['shipment' => 'This order has no saved product lines to send to ZR Express.']);
        }

        foreach ($products as $product) {
            if ($product['productName'] === '' || $product['quantity'] < 1) {
                throw ValidationException::withMessages(['shipment' => 'A saved product line is incomplete and cannot be booked with ZR Express.']);
            }
        }

        $payload = [
            'customer' => [
                'customerId' => (string) Str::uuid(),
                'name' => $name,
                'phone' => ['number1' => $phone],
            ],
            'deliveryAddress' => [
                'cityTerritoryId' => $destination['wilaya_id'],
                'districtTerritoryId' => $destination['baladiya_id'],
            ],
            'orderedProducts' => $products,
            'amount' => $amountCents / 100,
            'description' => 'Order '.$order->order_number,
            'deliveryType' => $deliveryType,
            'externalId' => $order->ulid,
        ];

        if ($deliveryType === 'home') {
            $street = trim(implode(', ', array_filter([$address->line_1, $address->line_2])));
            if ($street === '') {
                throw ValidationException::withMessages(['shipment' => 'The saved home delivery address has no street information.']);
            }
            $payload['deliveryAddress']['street'] = $street;
        } else {
            $payload['hubId'] = $hubId;
        }

        return $payload;
    }

    /** @return array{wilaya_id: string, baladiya_id: string} */
    private function destination(Order $order, OrderAddress $address): array
    {
        $snapshot = $order->zr_stopdesk_snapshot;
        $snapshotBaladiyaId = $order->delivery_type === 'stopdesk' && is_array($snapshot)
            ? ($snapshot['baladiya_id'] ?? null)
            : null;

        $baladiyaQuery = Baladiya::query()->with('wilaya');
        if (is_numeric($snapshotBaladiyaId)) {
            $baladiyaQuery->whereKey((int) $snapshotBaladiyaId);
        } else {
            $state = mb_strtolower(trim((string) $address->state));
            $city = mb_strtolower(trim((string) $address->city));
            $baladiyaQuery
                ->whereHas('wilaya', fn ($query) => $query->whereRaw('lower(name_fr) = ?', [$state])->orWhereRaw('lower(name_ar) = ?', [$state]))
                ->where(fn ($query) => $query->whereRaw('lower(name_fr) = ?', [$city])->orWhereRaw('lower(name_ar) = ?', [$city]));
        }

        $matches = $baladiyaQuery->limit(2)->get();
        if ($matches->count() !== 1) {
            throw ValidationException::withMessages(['shipment' => 'The saved city and wilaya do not resolve to one ZR Express destination. Correct the order address before booking.']);
        }

        $baladiya = $matches->first();
        $wilaya = $baladiya->wilaya;
        $snapshotWilayaId = $order->delivery_type === 'stopdesk' && is_array($snapshot)
            ? ($snapshot['wilaya_id'] ?? null)
            : null;

        if (is_numeric($snapshotWilayaId) && (int) $snapshotWilayaId !== (int) $baladiya->wilaya_id) {
            throw ValidationException::withMessages(['shipment' => 'The saved address does not match the selected stop desk territory.']);
        }

        $wilayaTerritoryId = $baladiya->zr_parent_territory_id ?: $wilaya?->zr_territory_id;
        if (! is_string($baladiya->zr_territory_id) || ! Str::isUuid($baladiya->zr_territory_id)
            || ! is_string($wilayaTerritoryId) || ! Str::isUuid($wilayaTerritoryId)) {
            throw ValidationException::withMessages(['shipment' => 'The saved destination is not mapped to ZR Express. Sync the territory catalog before booking.']);
        }

        return ['wilaya_id' => $wilayaTerritoryId, 'baladiya_id' => $baladiya->zr_territory_id];
    }

    private function internationalPhone(?string $value): string
    {
        $phone = preg_replace('/[\s().-]+/', '', trim((string) $value)) ?? '';
        if (str_starts_with($phone, '00')) {
            $phone = '+'.substr($phone, 2);
        }
        if (preg_match('/^0(\d{8,9})$/', $phone, $matches) === 1) {
            $phone = '+213'.$matches[1];
        }

        if (preg_match('/^\+213\d{8,9}$/', $phone) !== 1) {
            throw ValidationException::withMessages(['shipment' => 'The saved recipient phone number must be a valid Algerian international number for ZR Express.']);
        }

        return $phone;
    }
}
