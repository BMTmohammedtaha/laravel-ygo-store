<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly ActivityLogger $activityLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Order $order, array $data, ?User $actor = null): Shipment
    {
        $validated = $this->validate($data, creating: true);

        return DB::transaction(function () use ($order, $validated, $actor): Shipment {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [OrderStatus::Processing, OrderStatus::Packed, OrderStatus::Shipped], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Mark the order as processing or packed before shipping.',
                ]);
            }

            $status = isset($validated['status'])
                ? ShipmentStatus::from((string) $validated['status'])
                : ShipmentStatus::Shipped;

            $shipment = Shipment::query()->create([
                'order_id' => $locked->id,
                'carrier' => $this->nullable($validated['carrier'] ?? null),
                'service' => $this->nullable($validated['service'] ?? null),
                'tracking_number' => $this->nullable($validated['tracking_number'] ?? null),
                'tracking_url' => $this->nullable($validated['tracking_url'] ?? null),
                'status' => $status,
                'shipped_at' => $status === ShipmentStatus::Shipped || $status === ShipmentStatus::Delivered ? now() : null,
                'delivered_at' => $status === ShipmentStatus::Delivered ? now() : null,
                'notes' => $this->nullable($validated['notes'] ?? null),
            ]);

            if ($status === ShipmentStatus::Shipped) {
                if ($locked->status === OrderStatus::Processing) {
                    $this->workflow->transition($locked, OrderStatus::Packed, 'Shipment created', $actor);
                    $locked->refresh();
                }

                if ($locked->status !== OrderStatus::Shipped) {
                    $this->workflow->transition($locked, OrderStatus::Shipped, 'Shipment created', $actor);
                } elseif ($locked->shipped_at === null) {
                    $locked->shipped_at = now();
                    $locked->save();
                }
            }

            $this->activityLog->log('order.shipment_created', 'Shipment created for order '.$locked->order_number.'.', $locked, [
                'shipment_id' => $shipment->id,
                'status' => $status->value,
                'actor_id' => $actor?->id,
            ]);

            return $shipment->fresh() ?? $shipment;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Shipment $shipment, array $data, ?User $actor = null): Shipment
    {
        $validated = $this->validate($data, creating: false);

        return DB::transaction(function () use ($shipment, $validated, $actor): Shipment {
            $lockedShipment = Shipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($lockedShipment->order_id)->lockForUpdate()->firstOrFail();

            if (array_key_exists('status', $validated) && $validated['status'] !== null) {
                $newStatus = ShipmentStatus::from((string) $validated['status']);
                $lockedShipment->status = $newStatus;

                if ($newStatus === ShipmentStatus::Shipped && $lockedShipment->shipped_at === null) {
                    $lockedShipment->shipped_at = now();
                }

                if ($newStatus === ShipmentStatus::Delivered && $lockedShipment->delivered_at === null) {
                    $lockedShipment->delivered_at = now();
                }

                if ($newStatus === ShipmentStatus::Delivered && $lockedShipment->shipped_at === null) {
                    $lockedShipment->shipped_at = $lockedShipment->delivered_at;
                }
            }

            foreach (['carrier', 'service', 'tracking_number', 'tracking_url', 'notes'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $lockedShipment->{$field} = $this->nullable($validated[$field]);
                }
            }

            $lockedShipment->save();

            if ($lockedShipment->status === ShipmentStatus::Shipped) {
                $this->advanceOrderToShipped($order, $actor);
            }

            if ($lockedShipment->status === ShipmentStatus::Delivered) {
                if (in_array($order->status, [OrderStatus::Processing, OrderStatus::Packed], true)) {
                    $this->advanceOrderToShipped($order, $actor);
                    $order->refresh();
                }
            }

            if ($lockedShipment->status === ShipmentStatus::Delivered && $order->status === OrderStatus::Shipped) {
                $outstanding = Shipment::query()
                    ->where('order_id', $order->id)
                    ->whereIn('status', [ShipmentStatus::Pending->value, ShipmentStatus::Shipped->value])
                    ->exists();

                if (! $outstanding) {
                    $this->workflow->transition($order, OrderStatus::Delivered, 'All shipments delivered', $actor);
                }
            }

            $this->activityLog->log('order.shipment_updated', 'Shipment updated for order '.$order->order_number.'.', $order, [
                'shipment_id' => $lockedShipment->id,
                'status' => $lockedShipment->status->value,
                'actor_id' => $actor?->id,
            ]);

            return $lockedShipment->fresh() ?? $lockedShipment;
        });
    }

    private function advanceOrderToShipped(Order $order, ?User $actor): void
    {
        if ($order->status === OrderStatus::Processing) {
            $this->workflow->transition($order, OrderStatus::Packed, 'Shipment status synchronized', $actor);
            $order->refresh();
        }

        if ($order->status === OrderStatus::Packed) {
            $this->workflow->transition($order, OrderStatus::Shipped, 'Shipment status synchronized', $actor);
            $order->refresh();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validate(array $data, bool $creating): array
    {
        $rules = [
            'carrier' => ['nullable', 'string', 'max:100'],
            'service' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(ShipmentStatus::values())],
        ];

        $validator = Validator::make($data, $rules);
        $validated = $validator->validate();

        if ($creating) {
            return $validated;
        }

        return array_intersect_key($validated, array_flip([
            'carrier', 'service', 'tracking_number', 'tracking_url', 'notes', 'status',
        ]));
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
