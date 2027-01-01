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
        $this->locale($order->user?->locale ?? config('localization.default', 'en'));
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.refund_subject', ['number' => $this->order->order_number]))
            ->line(__('emails.refund_processed', ['total' => Money::format($this->amountCents, $this->order->currency)]))
            ->line(__('emails.order_number', ['number' => $this->order->order_number]))
            ->line($this->full ? __('emails.full_refund') : __('emails.partial_refund'));
    }
}
