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
            ->subject(__('emails.payment_received_subject', ['number' => $this->order->order_number]))
            ->line(__('emails.payment_received', ['total' => Money::format($this->payment->amount_cents, $this->payment->currency)]))
            ->line(__('emails.order_number', ['number' => $this->order->order_number]))
            ->line(__('emails.payment_status', ['status' => __('enums.payment_status.'.$this->order->payment_status->value)]));
    }
}
