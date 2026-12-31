<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RefundProcessed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Order $order,
        public int $amountCents,
        public bool $full = false,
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
            ->subject('Refund processed for order '.$this->order->order_number)
            ->line('A refund of '.Money::format($this->amountCents, $this->order->currency).' has been processed.')
            ->line('Order: '.$this->order->order_number)
            ->line($this->full ? 'This was a full refund.' : 'This was a partial refund.');
    }
}
