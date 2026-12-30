<?php

namespace App\Services\Orders;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Card;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function approve(Order $order, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $actor): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo(OrderStatus::Confirmed)) {
                throw new InvalidOrderTransitionException('Only pending orders can be approved.');
            }

            $items = $locked->items()->orderBy('product_id')->lockForUpdate()->get();

            foreach ($items as $item) {
                if ($item->product_id === null) {
                    continue;
                }

                $product = Product::withTrashed()->whereKey($item->product_id)->lockForUpdate()->first();

                if ($product === null) {
                    continue;
                }

                $this->inventory->decrement(
                    $product,
                    (int) $item->quantity,
                    InventoryMovementType::Sale,
                    'Order approved: '.$locked->order_number,
                    $locked,
                    $actor,
                );
            }

            $locked->status = OrderStatus::Confirmed;
            $locked->confirmed_at = now();
            $locked->save();

            $this->restoreAvailability($items);

            return $locked->fresh(['items', 'addresses', 'payments']) ?? $locked;
        });
    }

    public function cancel(Order $order, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $actor): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo(OrderStatus::Cancelled)) {
                throw new InvalidOrderTransitionException('This order can no longer be cancelled.');
            }

            $items = $locked->items()->orderBy('product_id')->lockForUpdate()->get();
            $wasConfirmed = $locked->status !== OrderStatus::Pending;

            if ($wasConfirmed) {
                foreach ($items as $item) {
                    if ($item->product_id === null) {
                        continue;
                    }

                    $product = Product::withTrashed()->whereKey($item->product_id)->lockForUpdate()->first();

                    if ($product === null) {
                        continue;
                    }

                    $this->inventory->increment(
                        $product,
                        (int) $item->quantity,
                        InventoryMovementType::Cancellation,
                        'Order cancelled: '.$locked->order_number,
                        $locked,
                        $actor,
                    );
                }

                $locked->restocked_at = now();
            }

            $locked->status = OrderStatus::Cancelled;
            $locked->cancelled_at = now();
            $locked->save();

            $this->restoreAvailability($items);

            return $locked->fresh(['items', 'addresses', 'payments']) ?? $locked;
        });
    }

    public function transition(Order $order, OrderStatus $target, ?User $actor = null): Order
    {
        if ($target === OrderStatus::Confirmed) {
            return $this->approve($order, $actor);
        }

        if ($target === OrderStatus::Cancelled) {
            return $this->cancel($order, $actor);
        }

        return DB::transaction(function () use ($order, $target): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo($target)) {
                throw new InvalidOrderTransitionException("Cannot transition order from {$locked->status->value} to {$target->value}.");
            }

            $locked->status = $target;
            $timestampColumn = match ($target) {
                OrderStatus::Processing => 'processing_at',
                OrderStatus::Packed => 'packed_at',
                OrderStatus::Shipped => 'shipped_at',
                OrderStatus::Delivered => 'delivered_at',
                OrderStatus::Refunded => 'refunded_at',
                default => null,
            };

            if ($timestampColumn !== null) {
                $locked->{$timestampColumn} = now();
            }

            $locked->save();

            return $locked->fresh(['items', 'addresses', 'payments']) ?? $locked;
        });
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     */
    private function restoreAvailability($items): void
    {
        foreach ($items->pluck('product_id')->filter()->unique() as $productId) {
            $hasOtherPending = OrderItem::query()
                ->where('product_id', $productId)
                ->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Pending))
                ->exists();

            if ($hasOtherPending) {
                continue;
            }

            $product = Product::withTrashed()->whereKey($productId)->first();

            if ($product !== null && ! $product->trashed() && $product->status === ProductStatus::PendingPurchase) {
                $product->status = ProductStatus::Active;
                $product->save();
            }
        }

        foreach ($items->pluck('card_id')->filter()->unique() as $cardId) {
            $hasOtherPending = OrderItem::query()
                ->where('card_id', $cardId)
                ->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Pending))
                ->exists();

            if ($hasOtherPending) {
                continue;
            }

            Card::query()
                ->whereKey($cardId)
                ->where('status', Card::STATUS_PENDING_PURCHASE)
                ->update(['status' => Card::STATUS_ACTIVE]);
        }
    }
}
