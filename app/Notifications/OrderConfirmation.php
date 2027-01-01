<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderConfirmation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order)
    {
        $this->afterCommit();
        $this->locale($order->user?->locale ?? app()->getLocale());
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing(['items', 'addresses']);
        $message = (new MailMessage)
            ->subject(__('emails.order_confirmation_subject', ['number' => $order->order_number]))
            ->line(__('emails.order_thank_you', ['number' => $order->order_number]))
            ->line(__('emails.order_total', ['total' => Money::format($order->grand_total_cents, $order->currency)]));

        foreach ($order->items as $item) {
            $message->line(__('emails.order_item', ['quantity' => $item->quantity, 'name' => $item->product_name, 'total' => Money::format($item->line_total_cents, $order->currency)]));
        }

        $shipping = $order->addresses->first(fn ($address): bool => $address->type->value === 'shipping');

        if ($shipping !== null) {
            $message->line(__('emails.shipping_to', ['address' => implode(', ', array_filter([
                $shipping->first_name.' '.$shipping->last_name,
                $shipping->line_1,
                $shipping->line_2,
                $shipping->city,
                $shipping->state,
                $shipping->postal_code,
                $shipping->country,
            ]))]));
        }

        $payment = $order->payments()->latest('id')->first();

        if ($payment !== null) {
            $message->line(__('emails.payment_method', ['method' => $payment->gateway]));
        }

        return $message;
    }
}
