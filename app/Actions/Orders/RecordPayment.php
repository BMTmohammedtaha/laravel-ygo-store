<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentReceived;
use App\Services\ActivityLogger;
use App\Services\Orders\OrderWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class RecordPayment
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly ActivityLogger $activityLog,
    ) {}

    public function handle(Order $order, ?User $actor = null, ?Payment $payment = null): Order
    {
        return DB::transaction(function () use ($order, $actor, $payment): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [OrderStatus::Cancelled, OrderStatus::Refunded], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Payments cannot be recorded for cancelled or refunded orders.',
                ]);
            }

            $paymentQuery = $locked->payments()->orderBy('id');
            $lockedPayment = $payment !== null
                ? $paymentQuery->whereKey($payment->id)->lockForUpdate()->first()
                : $paymentQuery->lockForUpdate()->first();

            if ($lockedPayment === null) {
                throw ValidationException::withMessages([
                    'payment' => 'This order has no payment to record.',
                ]);
            }

            if (! in_array($lockedPayment->status, [PaymentStatus::Pending, PaymentStatus::Failed], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment has already been recorded.',
                ]);
            }

            $lockedPayment->status = PaymentStatus::Paid;
            $lockedPayment->amount_cents = $locked->grand_total_cents;
            $lockedPayment->paid_at = now();
            $lockedPayment->save();

            $locked->payment_status = PaymentStatus::Paid;
            $locked->save();

            if ($locked->status === OrderStatus::Pending) {
                $this->workflow->transition($locked, OrderStatus::Confirmed, 'Payment recorded', $actor);
            }

            $this->activityLog->log('order.payment_recorded', 'Payment recorded for order '.$locked->order_number.'.', $locked, [
                'payment_id' => $lockedPayment->id,
                'amount_cents' => $lockedPayment->amount_cents,
                'actor_id' => $actor?->id,
            ]);

            DB::afterCommit(function () use ($locked, $lockedPayment): void {
                Notification::route('mail', $locked->email)->notify(
                    new PaymentReceived($locked, $lockedPayment),
                );
            });

            return $locked->fresh(['items', 'addresses', 'payments', 'shipments']) ?? $locked;
        });
    }
}
