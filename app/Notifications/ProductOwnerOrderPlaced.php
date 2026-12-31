<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductOwnerOrderPlaced extends Notification
{
    use Queueable;

    /** @param list<array{name: string, quantity: int}> $items */
    public function __construct(
        public readonly string $orderNumber,
        public readonly string $orderUlid,
        public readonly array $items,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Product purchase: order '.$this->orderNumber)
            ->greeting('A product you manage was purchased.')
            ->line('Order '.$this->orderNumber);

        foreach ($this->items as $item) {
            $mail->line($item['name'].' × '.$item['quantity']);
        }

        return $mail->line('Sign in to the admin dashboard to review your purchase notification.');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'product_order_placed',
            'order_number' => $this->orderNumber,
            'order_ulid' => $this->orderUlid,
            'items' => $this->items,
        ];
    }
}
