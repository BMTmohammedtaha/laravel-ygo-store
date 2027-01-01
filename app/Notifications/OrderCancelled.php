<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Order $order,
        public ?string $reason = null,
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
        $message = (new MailMessage)
            ->subject(__('emails.order_cancelled_subject', ['number' => $this->order->order_number]))
            ->line(__('emails.order_cancelled', ['number' => $this->order->order_number]));

        if ($this->reason !== null && trim($this->reason) !== '') {
            $message->line(__('emails.reason', ['reason' => $this->reason]));
        }

        return $message;
    }
}
