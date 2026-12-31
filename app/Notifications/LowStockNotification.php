<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Product $product,
        public int $stockQuantity,
        public int $threshold,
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
        $statusLabel = $this->stockQuantity <= 0 ? 'Out of stock' : 'Low stock';

        return (new MailMessage)
            ->subject("{$statusLabel}: {$this->product->name} ({$this->product->sku})")
            ->line("Inventory for {$this->product->name} (SKU: {$this->product->sku}) has dropped below its threshold.")
            ->line("Current stock: {$this->stockQuantity}")
            ->line("Alert threshold: {$this->threshold}")
            ->action('View product', url('/admin/products/'.$this->product->ulid));
    }
}
