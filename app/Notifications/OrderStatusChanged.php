<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Order $order,
        public OrderStatus $from,
        public OrderStatus $to,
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
            ->subject(__('emails.order_status_subject', ['number' => $this->order->order_number]))
            ->line(__('emails.order_status_now', ['number' => $this->order->order_number, 'status' => __('enums.order_status.'.$this->to->value)]))
            ->line(__('emails.previous_status', ['status' => __('enums.order_status.'.$this->from->value)]));
    }
}
