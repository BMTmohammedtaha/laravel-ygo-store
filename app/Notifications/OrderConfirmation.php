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
            ->subject('Order confirmation '.$order->order_number)
            ->line('Thank you for your order '.$order->order_number.'.')
            ->line('Order total: '.Money::format($order->grand_total_cents, $order->currency));

        foreach ($order->items as $item) {
            $message->line($item->quantity.' × '.$item->product_name.' — '.Money::format($item->line_total_cents, $order->currency));
        }

        $shipping = $order->addresses->first(fn ($address): bool => $address->type->value === 'shipping');

        if ($shipping !== null) {
            $message->line('Shipping to: '.implode(', ', array_filter([
                $shipping->first_name.' '.$shipping->last_name,
                $shipping->line_1,
                $shipping->line_2,
                $shipping->city,
                $shipping->state,
                $shipping->postal_code,
                $shipping->country,
            ])));
        }

        $payment = $order->payments()->latest('id')->first();

        if ($payment !== null) {
            $message->line('Payment method: '.$payment->gateway);
        }

        return $message;
    }
}
