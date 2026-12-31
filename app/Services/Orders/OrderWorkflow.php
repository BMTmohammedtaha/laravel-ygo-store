<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Card;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderStatusChanged;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class OrderWorkflow
{
    public function __construct(private readonly ActivityLogger $activityLog) {}

    /**
     * @throws InvalidOrderTransitionException
     */
    public function transition(
        Order $order,
        OrderStatus $target,
        User|string|null $reason = null,
        User|string|null $actor = null,
        bool $notify = true,
    ): Order {
        if ($reason instanceof User) {
            $userActor = $reason;
            $reasonText = is_string($actor) ? $actor : null;
            $reason = $reasonText;
            $actor = $userActor;
        } elseif (is_string($actor)) {
            $reason = $reason ?? $actor;
            $actor = null;
        } elseif ($actor === null) {
            $actor = null;
        }

        return DB::transaction(function () use ($order, $target, $reason, $actor, $notify): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($target)) {
                throw new InvalidOrderTransitionException(
                    "Cannot transition order from {$from->value} to {$target->value}.",
                );
            }

            $locked->status = $target;
            $timestampColumn = $this->timestampColumn($target);

            if ($timestampColumn !== null && $locked->{$timestampColumn} === null) {
                $locked->{$timestampColumn} = now();
            }

            $locked->save();

            if ($target === OrderStatus::Confirmed) {
                $this->restoreAvailability($locked);
            }

            $this->activityLog->log('order.status_changed', 'Order '.$locked->order_number.' status changed.', $locked, [
                'from' => $from->value,
                'to' => $target->value,
                'reason' => $reason,
                'actor_id' => $actor?->id,
            ]);

            if ($notify) {
                DB::afterCommit(function () use ($locked, $from, $target): void {
                    Notification::route('mail', $locked->email)->notify(
                        new OrderStatusChanged($locked, $from, $target),
                    );
                });
            }

            return $locked->fresh(['items', 'addresses', 'payments', 'shipments']) ?? $locked;
        });
    }

    public function confirm(Order $order, ?User $actor = null, ?string $reason = null): Order
    {
        return $this->transition($order, OrderStatus::Confirmed, $reason, $actor);
    }

    public function restoreAvailability(Order $order): void
    {
        $items = $order->items()->get();

        foreach ($items->pluck('product_id')->filter()->unique() as $productId) {
            $hasOtherOrder = OrderItem::query()
                ->where('product_id', $productId)
                ->where('order_id', '!=', $order->id)
                ->whereHas('order', fn ($query) => $query->whereNotIn('status', [
                    OrderStatus::Cancelled->value,
                    OrderStatus::Refunded->value,
                ]))
                ->exists();

            if ($hasOtherOrder) {
                continue;
            }

            $product = Product::withTrashed()->whereKey($productId)->first();

            if ($product !== null && ! $product->trashed() && $product->status === ProductStatus::PendingPurchase) {
                $product->status = ProductStatus::Active;
                $product->save();
            }
        }

        foreach ($items->pluck('card_id')->filter()->unique() as $cardId) {
            $hasOtherOrder = OrderItem::query()
                ->where('card_id', $cardId)
                ->where('order_id', '!=', $order->id)
                ->whereHas('order', fn ($query) => $query->whereNotIn('status', [
                    OrderStatus::Cancelled->value,
                    OrderStatus::Refunded->value,
                ]))
                ->exists();

            if ($hasOtherOrder) {
                continue;
            }

            Card::query()
                ->whereKey($cardId)
                ->where('status', Card::STATUS_PENDING_PURCHASE)
                ->update(['status' => Card::STATUS_ACTIVE]);
        }
    }

    private function timestampColumn(OrderStatus $status): ?string
    {
        return match ($status) {
            OrderStatus::Confirmed => 'confirmed_at',
            OrderStatus::Processing => 'processing_at',
            OrderStatus::Packed => 'packed_at',
            OrderStatus::Shipped => 'shipped_at',
            OrderStatus::Delivered => 'delivered_at',
            OrderStatus::Cancelled => 'cancelled_at',
            OrderStatus::Refunded => 'refunded_at',
            default => null,
        };
    }
}
