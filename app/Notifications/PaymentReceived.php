<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Order $order,
        public Payment $payment,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Payment received for order '.$this->order->order_number)
            ->line('We received your payment of '.Money::format($this->payment->amount_cents, $this->payment->currency).'.')
            ->line('Order: '.$this->order->order_number)
            ->line('Payment status: '.$this->order->payment_status->value.'.');
    }
}
