<?php

namespace App\Actions\Orders;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\RefundProcessed;
use App\Services\ActivityLogger;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class RefundOrder
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ActivityLogger $activityLog,
    ) {}

    public function handle(
        Order $order,
        int $amountCents,
        bool $restock = false,
        ?string $reason = null,
        ?User $actor = null,
    ): Order {
        return DB::transaction(function () use ($order, $amountCents, $restock, $reason, $actor): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'order' => 'Cancelled orders cannot be refunded.',
                ]);
            }

            if (! in_array($locked->payment_status, [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Only paid orders can be refunded.',
                ]);
            }

            $payment = $locked->payments()
                ->whereIn('status', [PaymentStatus::Paid->value, PaymentStatus::PartiallyRefunded->value])
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                throw ValidationException::withMessages([
                    'order' => 'This order has no paid payment to refund.',
                ]);
            }

            $remaining = (int) $payment->amount_cents - (int) $payment->refunded_amount_cents;

            if ($amountCents < 1 || $amountCents > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Refund amount must be between 1 and '.max(0, $remaining).' cents.',
                ]);
            }

            if ($restock && $locked->restocked_at !== null) {
                throw ValidationException::withMessages([
                    'restock' => 'Stock has already been restored for this order.',
                ]);
            }

            if ($restock) {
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
                        InventoryMovementType::Return,
                        'Refund restock',
                        $locked,
                        $actor,
                    );
                }

                $locked->restocked_at = now();
            }

            $newRefunded = (int) $payment->refunded_amount_cents + $amountCents;
            $full = $newRefunded >= (int) $payment->amount_cents;

            $payment->refunded_amount_cents = $newRefunded;
            $payment->status = $full ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;
            $payment->refunded_at = $payment->refunded_at ?? now();
            $payment->save();

            $locked->payment_status = $payment->status;

            if ($full) {
                $locked->refunded_at = $locked->refunded_at ?? now();

                if ($locked->status !== OrderStatus::Refunded) {
                    $locked->status = OrderStatus::Refunded;
                }
            }

            $locked->save();

            $this->activityLog->log('order.refunded', 'Refund processed for order '.$locked->order_number.'.', $locked, [
                'amount_cents' => $amountCents,
                'full' => $full,
                'restocked' => $restock,
                'reason' => $reason,
                'actor_id' => $actor?->id,
            ]);

            DB::afterCommit(function () use ($locked, $amountCents, $full): void {
                Notification::route('mail', $locked->email)->notify(
                    new RefundProcessed($locked, $amountCents, $full),
                );
            });

            return $locked->fresh(['items', 'addresses', 'payments', 'shipments']) ?? $locked;
        });
    }
}
