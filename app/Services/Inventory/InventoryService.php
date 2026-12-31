<?php

namespace App\Services\Inventory;

use App\Enums\InventoryMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Services\Content\StoreSettingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class InventoryService
{
    public function adjust(
        Product $product,
        int $delta,
        InventoryMovementType $type,
        ?string $reason = null,
        ?Model $reference = null,
        ?User $user = null,
    ): InventoryMovement {
        return DB::transaction(function () use ($product, $delta, $type, $reason, $reference, $user): InventoryMovement {
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $before = (int) $locked->stock_quantity;
            $after = $before + $delta;

            if ($after < 0) {
                throw new InsufficientStockException(
                    (int) $locked->id,
                    $locked->name,
                    abs($delta),
                    $before,
                );
            }

            return $this->applyLockedChange($product, $locked, $before, $after, $delta, $type, $reason, $reference, $user);
        });
    }

    public function setStock(
        Product $product,
        int $newStock,
        InventoryMovementType $type = InventoryMovementType::Adjustment,
        ?string $reason = null,
        ?Model $reference = null,
        ?User $user = null,
    ): InventoryMovement {
        return DB::transaction(function () use ($product, $newStock, $type, $reason, $reference, $user): InventoryMovement {
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            if ($newStock < 0) {
                throw new InsufficientStockException(
                    (int) $locked->id,
                    $locked->name,
                    abs($newStock),
                    (int) $locked->stock_quantity,
                );
            }

            $before = (int) $locked->stock_quantity;

            return $this->applyLockedChange(
                $product,
                $locked,
                $before,
                $newStock,
                $newStock - $before,
                $type,
                $reason,
                $reference,
                $user,
            );
        });
    }

    public function increment(
        Product $product,
        int $quantity,
        InventoryMovementType $type,
        ?string $reason = null,
        ?Model $reference = null,
        ?User $user = null,
    ): InventoryMovement {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than zero.');
        }

        return $this->adjust($product, $quantity, $type, $reason, $reference, $user);
    }

    public function decrement(
        Product $product,
        int $quantity,
        InventoryMovementType $type,
        ?string $reason = null,
        ?Model $reference = null,
        ?User $user = null,
    ): InventoryMovement {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than zero.');
        }

        return $this->adjust($product, -$quantity, $type, $reason, $reference, $user);
    }

    public function decrease(
        Product $product,
        int $quantity,
        InventoryMovementType $type,
        ?Model $reference = null,
        ?User $user = null,
        ?string $reason = null,
    ): InventoryMovement {
        return $this->decrement($product, $quantity, $type, $reason, $reference, $user);
    }

    public function increase(
        Product $product,
        int $quantity,
        InventoryMovementType $type,
        ?string $reason = null,
        ?Model $reference = null,
        ?User $user = null,
    ): InventoryMovement {
        return $this->increment($product, $quantity, $type, $reason, $reference, $user);
    }

    private function applyLockedChange(
        Product $product,
        Product $locked,
        int $before,
        int $after,
        int $delta,
        InventoryMovementType $type,
        ?string $reason,
        ?Model $reference,
        ?User $user,
    ): InventoryMovement {
        $locked->stock_quantity = $after;
        $locked->save();

        $movement = InventoryMovement::query()->create([
            'product_id' => $locked->id,
            'quantity_delta' => $delta,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'type' => $type,
            'reason' => $reason,
            'reference_type' => $reference === null ? null : $reference::class,
            'reference_id' => $reference?->getKey(),
            'user_id' => $user?->id,
        ]);

        $product->setAttribute('stock_quantity', $after);

        $this->notifyIfLowStock($locked, $before, $after, $delta);

        return $movement;
    }

    private function notifyIfLowStock(Product $locked, int $before, int $after, int $delta): void
    {
        if ($delta >= 0 || $locked->trashed()) {
            return;
        }

        $settings = app(StoreSettingService::class);

        if (! (bool) $settings->get('notifications.low_stock_enabled', true)) {
            return;
        }

        $threshold = $locked->low_stock_threshold ?? (int) $settings->get('inventory.low_stock_threshold', 3);
        $crossedBelow = ($threshold > 0 && $before >= $threshold && $after < $threshold)
            || ($threshold === 0 && $before > 0 && $after === 0);

        if (! $crossedBelow) {
            return;
        }

        $recipient = $settings->get('notifications.admin_email') ?: config('mail.from.address');

        if (is_string($recipient) && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            Notification::route('mail', $recipient)->notify(
                new LowStockNotification($locked, $after, $threshold),
            );
        }
    }
}
