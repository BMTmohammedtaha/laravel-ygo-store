<?php

namespace App\Actions\Orders;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderCancelled;
use App\Services\ActivityLogger;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\OrderWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class CancelOrder
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ActivityLogger $activityLog,
        private readonly OrderWorkflow $workflow,
    ) {}

    public function handle(Order $order, string|User|null $reason = null, ?User $actor = null): Order
    {
        if ($reason instanceof User && $actor === null) {
            $actor = $reason;
            $reason = null;
        }

        return DB::transaction(function () use ($order, $reason, $actor): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $allowedStatuses = [
                OrderStatus::Pending,
                OrderStatus::Confirmed,
                OrderStatus::Processing,
                OrderStatus::Packed,
            ];

            if (! in_array($locked->status, $allowedStatuses, true)) {
                throw new InvalidOrderTransitionException(
                    "Order in status {$locked->status->value} cannot be cancelled.",
                );
            }

            if (! in_array($locked->payment_status, [PaymentStatus::Pending, PaymentStatus::Failed], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Refund the payment before cancelling; use the refund action instead.',
                ]);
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

                $this->inventory->increase(
                    $product,
                    (int) $item->quantity,
                    InventoryMovementType::Cancellation,
                    'Order cancelled'.($reason !== null && trim((string) $reason) !== '' ? ': '.trim((string) $reason) : ''),
                    $locked,
                    $actor,
                );
            }

            $locked->restocked_at = now();
            $locked->status = OrderStatus::Cancelled;
            $locked->cancelled_at = $locked->cancelled_at ?? now();
            $locked->save();

            $this->workflow->restoreAvailability($locked);

            $this->activityLog->log('order.cancelled', 'Order '.$locked->order_number.' cancelled.', $locked, [
                'reason' => $reason,
                'actor_id' => $actor?->id,
            ]);

            DB::afterCommit(function () use ($locked, $reason): void {
                Notification::route('mail', $locked->email)->notify(
                    new OrderCancelled($locked, $reason),
                );
            });

            return $locked->fresh(['items', 'addresses', 'payments', 'shipments']) ?? $locked;
        });
    }
}
