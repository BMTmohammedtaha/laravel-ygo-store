<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\OrderOwnerNotification;
use App\Models\User;
use App\Notifications\ProductOwnerOrderPlaced;
use App\Services\Content\StoreSettingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;

class SendProductOwnerOrderNotifications implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $orderId) {}

    public function uniqueId(): string
    {
        return 'product-owner-order-notifications:'.$this->orderId;
    }

    public function handle(StoreSettingService $settings): void
    {
        $order = Order::query()->with('items')->findOrFail($this->orderId);
        $groups = $order->items->groupBy(fn ($item): string => $item->owner_user_id_snapshot === null
            ? 'platform'
            : 'user:'.$item->owner_user_id_snapshot);
        $platformEmail = (string) ($settings->get('notifications.admin_email') ?: config('mail.from.address'));

        foreach ($groups as $ownerKey => $items) {
            $ownerId = $items->first()->owner_user_id_snapshot;
            $owner = $ownerId === null ? null : User::query()->find($ownerId);
            $email = $ownerId === null
                ? ($items->first()->owner_email_snapshot ?: $platformEmail)
                : $items->first()->owner_email_snapshot;
            if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }

            $ledger = OrderOwnerNotification::query()->firstOrCreate(
                ['order_id' => $order->id, 'owner_key' => $ownerKey],
                [
                    'owner_user_id' => $ownerId,
                    'recipient_email' => $email,
                    'recipient_name' => $items->first()->owner_name_snapshot ?? ($ownerId === null ? 'Platform Admin' : null),
                ],
            );

            $notificationItems = $items->map(function ($item): array {
                $notificationItem = ['name' => $item->product_name, 'quantity' => (int) $item->quantity];
                if (($item->product_snapshot['product_status'] ?? null) === 'pre-release') {
                    $notificationItem['release_date'] = $item->product_snapshot['release_date'] ?? null;
                }

                return $notificationItem;
            })->values()->all();
            $notificationItems = array_values($notificationItems);
            $notification = new ProductOwnerOrderPlaced($order->order_number, $order->ulid, $notificationItems, $order->id);

            if ($ownerId === null && $ledger->dashboard_notified_at === null) {
                $administrators = User::query()
                    ->where('is_active', true)
                    ->whereHas('roles', fn ($query) => $query->where('name', 'admin'))
                    ->get();
                if ($administrators->isNotEmpty()) {
                    Notification::sendNow($administrators, $notification, ['database']);
                    $ledger->forceFill(['dashboard_notified_at' => now()])->save();
                }
            } elseif ($owner !== null && $ledger->dashboard_notified_at === null) {
                Notification::sendNow($owner, $notification, ['database']);
                $ledger->forceFill(['dashboard_notified_at' => now()])->save();
            }

            if ($ledger->email_sent_at === null) {
                Notification::sendNow(Notification::route('mail', $email), $notification, ['mail']);
                $ledger->forceFill(['email_sent_at' => now()])->save();
            }
        }

        $preReleaseItems = $order->items
            ->filter(fn ($item): bool => ($item->product_snapshot['product_status'] ?? null) === 'pre-release')
            ->map(fn ($item): array => [
                'name' => $item->product_name,
                'quantity' => (int) $item->quantity,
                'release_date' => $item->product_snapshot['release_date'] ?? null,
            ])->values()->all();

        if ($preReleaseItems !== []) {
            $ledger = OrderOwnerNotification::query()->firstOrCreate(
                ['order_id' => $order->id, 'owner_key' => 'pre-release-admin'],
                ['owner_user_id' => null, 'recipient_email' => $platformEmail, 'recipient_name' => 'Platform Admin'],
            );
            $notification = new ProductOwnerOrderPlaced($order->order_number, $order->ulid, $preReleaseItems, $order->id);
            if ($ledger->dashboard_notified_at === null) {
                $administrators = User::query()->where('is_active', true)->whereHas('roles', fn ($query) => $query->where('name', 'admin'))->get();
                if ($administrators->isNotEmpty()) {
                    Notification::sendNow($administrators, $notification, ['database']);
                    $ledger->forceFill(['dashboard_notified_at' => now()])->save();
                }
            }
            if ($ledger->email_sent_at === null && filter_var($platformEmail, FILTER_VALIDATE_EMAIL) !== false) {
                Notification::sendNow(Notification::route('mail', $platformEmail), $notification, ['mail']);
                $ledger->forceFill(['email_sent_at' => now()])->save();
            }
        }
    }
}
