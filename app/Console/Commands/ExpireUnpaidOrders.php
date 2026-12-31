<?php

namespace App\Console\Commands;

use App\Actions\Orders\CancelOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\ActivityLogger;
use App\Services\Content\StoreSettingService;
use Illuminate\Console\Command;
use Throwable;

class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid {--hours= : Hours before an unpaid order is considered expired}';

    protected $description = 'Cancel unpaid pending orders that have exceeded the expiry window';

    public function handle(
        CancelOrder $cancelOrder,
        StoreSettingService $settings,
        ActivityLogger $activityLog,
    ): int {
        $hoursOption = $this->option('hours');
        $configured = $settings->get('orders.unpaid_expiry_hours', 48);
        $hours = $hoursOption !== null && $hoursOption !== ''
            ? (int) $hoursOption
            : (int) $configured;
        $hours = max(1, $hours);

        $cutoff = now()->subHours($hours);
        $cancelled = 0;
        $reason = 'Expired unpaid order';

        Order::query()
            ->where('status', OrderStatus::Pending->value)
            ->where('payment_status', PaymentStatus::Pending->value)
            ->whereNotNull('placed_at')
            ->where('placed_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(50, function ($orders) use (&$cancelled, $hours, $reason, $cancelOrder, $activityLog): void {
                foreach ($orders as $order) {
                    try {
                        $result = $cancelOrder->handle($order, $reason, null);
                        $activityLog->log('order.expired', 'Order '.$order->order_number.' expired.', $result, [
                            'reason' => $reason,
                            'hours' => $hours,
                        ]);
                        $cancelled++;
                    } catch (Throwable $exception) {
                        report($exception);
                        $this->components->warn('Could not expire order '.$order->order_number.': '.$exception->getMessage());
                    }
                }
            });

        $this->info("Expired {$cancelled} unpaid order(s).");

        return self::SUCCESS;
    }
}
