<?php

namespace App\Actions\Orders;

use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Orders\ShipmentService;
use App\Services\Shipping\ZRExpressClient;
use App\Services\Shipping\ZRExpressShipmentStatusMapper;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SyncZrExpressShipment
{
    public function __construct(
        private readonly ZRExpressClient $client,
        private readonly ZRExpressShipmentStatusMapper $mapper,
        private readonly ShipmentService $shipments,
        private readonly ActivityLogger $activityLog,
    ) {}

    public function handle(Order $order, Shipment $shipment, ?User $actor = null): Shipment
    {
        abort_unless($shipment->order_id === $order->id, 404);
        if (strcasecmp((string) $shipment->carrier, 'ZR Express') !== 0) {
            throw ValidationException::withMessages(['shipment' => 'Only ZR Express shipments can be synchronized.']);
        }
        if (! filled($shipment->tracking_number)) {
            throw ValidationException::withMessages(['shipment' => 'This ZR Express shipment has no tracking reference to synchronize.']);
        }

        try {
            $parcel = $this->client->track((string) $shipment->tracking_number);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            throw ValidationException::withMessages(['shipment' => is_string($message) ? $message : 'ZR Express tracking is not configured.']);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['shipment' => $exception->getMessage()]);
        } catch (Throwable) {
            throw ValidationException::withMessages(['shipment' => 'ZR Express tracking failed. Local shipment data was not changed.']);
        }
        $providerState = $parcel['state']['name'] ?? null;
        if (! is_string($providerState) || trim($providerState) === '') {
            throw ValidationException::withMessages(['shipment' => 'ZR Express returned a missing or malformed parcel state. Local shipment data was not changed.']);
        }

        $newStatus = $this->mapper->map($providerState);
        if ($newStatus === null) {
            throw ValidationException::withMessages(['shipment' => 'ZR Express returned an unrecognized parcel state. Local shipment data was not changed.']);
        }

        $oldStatus = $shipment->status;
        if ($this->isRegression($oldStatus, $newStatus)) {
            $this->activityLog->log('order.zr_express_sync_ignored', 'ZR Express reported a state older than the local shipment milestone; the local state was kept.', $order, [
                'shipment_id' => $shipment->id,
                'old_status' => $oldStatus->value,
                'provider_status' => $newStatus->value,
                'outcome' => 'ignored_regression',
                'actor_id' => $actor?->id,
            ]);

            return $shipment->fresh() ?? $shipment;
        }

        return $this->shipments->update($shipment, ['status' => $newStatus->value], $actor);
    }

    private function isRegression(ShipmentStatus $current, ShipmentStatus $incoming): bool
    {
        if ($current === ShipmentStatus::Returned) {
            return $incoming !== ShipmentStatus::Returned;
        }

        $rank = [
            ShipmentStatus::Pending->value => 0,
            ShipmentStatus::Shipped->value => 1,
            ShipmentStatus::Delivered->value => 2,
            ShipmentStatus::Returned->value => 3,
        ];

        return $rank[$incoming->value] < $rank[$current->value];
    }
}
