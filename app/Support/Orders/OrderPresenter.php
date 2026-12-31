<?php

namespace App\Support\Orders;

use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shipment;
use App\Services\Payments\PaymentGatewayManager;
use App\Support\Money;

class OrderPresenter
{
    public function __construct(private readonly PaymentGatewayManager $gateways) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(Order $order): array
    {
        $currency = $order->currency;
        $itemsCount = array_key_exists('items_count', $order->getAttributes())
            ? (int) $order->getAttributes()['items_count']
            : ($order->relationLoaded('items') ? $order->items->count() : $order->items()->count());

        return [
            'id' => $order->id,
            'ulid' => $order->ulid,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $this->statusLabel($order->status->value),
            'payment_status' => $order->payment_status->value,
            'payment_status_label' => $this->statusLabel($order->payment_status->value),
            'items_count' => $itemsCount,
            'subtotal_cents' => $order->subtotal_cents,
            'discount_total_cents' => $order->discount_total_cents,
            'shipping_total_cents' => $order->shipping_total_cents,
            'tax_total_cents' => $order->tax_total_cents,
            'grand_total_cents' => $order->grand_total_cents,
            'currency' => $currency,
            'subtotal_formatted' => Money::format($order->subtotal_cents, $currency),
            'discount_total_formatted' => Money::format($order->discount_total_cents, $currency),
            'shipping_total_formatted' => Money::format($order->shipping_total_cents, $currency),
            'tax_total_formatted' => Money::format($order->tax_total_cents, $currency),
            'grand_total_formatted' => Money::format($order->grand_total_cents, $currency),
            'coupon_code' => $order->coupon_code,
            'placed_at' => $order->placed_at?->toIso8601String(),
            'placed_at_formatted' => $order->placed_at?->format('M j, Y g:i A'),
            'created_at' => $order->created_at?->toIso8601String(),
            'created_at_formatted' => $order->created_at?->format('M j, Y g:i A'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Order $order): array
    {
        $order->loadMissing([
            'items.product',
            'addresses',
            'payments',
            'shipments',
        ]);

        $currency = $order->currency;
        $payment = $order->payments->sortByDesc('id')->first();
        $instructions = $this->instructionsFor($order, $payment);

        $addresses = $order->addresses->map(fn (OrderAddress $address): array => [
            'id' => $address->id,
            'type' => $address->type->value,
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'full_name' => trim($address->first_name.' '.$address->last_name),
            'company' => $address->company,
            'phone' => $address->phone,
            'line_1' => $address->line_1,
            'line_2' => $address->line_2,
            'city' => $address->city,
            'state' => $address->state,
            'postal_code' => $address->postal_code,
            'country' => $address->country,
            'formatted_lines' => array_values(array_filter([
                trim($address->first_name.' '.$address->last_name),
                $address->company,
                $address->line_1,
                $address->line_2,
                $address->city.($address->state ? ', '.$address->state : '').' '.$address->postal_code,
                $address->country,
            ], fn (?string $line): bool => filled($line))),
        ])->values()->all();

        $shippingAddress = collect($addresses)->firstWhere('type', 'shipping');
        $billingAddress = collect($addresses)->firstWhere('type', 'billing');

        $payments = $order->payments->map(fn (Payment $payment): array => [
            'id' => $payment->id,
            'method' => $payment->method->value,
            'method_label' => $this->gateways->labelForKey($payment->method->value),
            'gateway' => $payment->gateway,
            'status' => $payment->status->value,
            'status_label' => $this->statusLabel($payment->status->value),
            'amount_cents' => $payment->amount_cents,
            'refunded_amount_cents' => $payment->refunded_amount_cents,
            'currency' => $payment->currency,
            'amount_formatted' => Money::format($payment->amount_cents, $payment->currency),
            'refunded_amount_formatted' => Money::format($payment->refunded_amount_cents, $payment->currency),
            'paid_at' => $payment->paid_at?->toIso8601String(),
            'refunded_at' => $payment->refunded_at?->toIso8601String(),
        ])->values()->all();

        $primaryPayment = $payments[0] ?? null;

        if ($primaryPayment !== null) {
            $primaryPayment['instructions'] = $instructions;
        }

        $ordersDetail = $this->summary($order);
        $ordersDetail['items_count'] = $order->items->count();

        return [
            ...$ordersDetail,
            'email' => $order->email,
            'phone' => $order->phone,
            'is_tax_inclusive' => false,
            'items' => $order->items->map(fn (OrderItem $item): array => $this->item($item, $currency))->values()->all(),
            'addresses' => $addresses,
            'shipping_address' => $shippingAddress,
            'billing_address' => $billingAddress,
            'shipping_method_name' => $order->shipping_method_name,
            'customer_note' => $order->customer_note,
            'payment' => $primaryPayment,
            'payment_instructions' => $instructions,
            'payments' => $payments,
            'shipments' => $order->shipments->map(fn (Shipment $shipment): array => $this->shipment($shipment))->values()->all(),
            'timeline' => $this->timeline($order),
            'placed_at' => $order->placed_at?->toIso8601String(),
            'confirmed_at' => $order->confirmed_at?->toIso8601String(),
            'processing_at' => $order->processing_at?->toIso8601String(),
            'packed_at' => $order->packed_at?->toIso8601String(),
            'shipped_at' => $order->shipped_at?->toIso8601String(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'refunded_at' => $order->refunded_at?->toIso8601String(),
            'restocked_at' => $order->restocked_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(OrderItem $item, string $currency): array
    {
        $product = $item->product;
        $productUrl = null;

        if ($product !== null && ! $product->trashed() && $product->status === ProductStatus::Active) {
            $productUrl = '/products/'.$product->ulid;
        }

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'name' => $item->product_name,
            'product_name' => $item->product_name,
            'product_slug' => $item->product_slug,
            'product_url' => $productUrl,
            'sku' => $item->sku,
            'product_type' => $item->product_type->value,
            'quantity' => $item->quantity,
            'unit_price_cents' => $item->unit_price_cents,
            'unit_price_formatted' => Money::format($item->unit_price_cents, $currency),
            'line_total_cents' => $item->line_total_cents,
            'line_total_formatted' => Money::format($item->line_total_cents, $currency),
            'product_snapshot' => $item->product_snapshot,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function shipment(Shipment $shipment): array
    {
        return [
            'id' => $shipment->id,
            'carrier' => $shipment->carrier,
            'service' => $shipment->service,
            'tracking_number' => $shipment->tracking_number,
            'tracking_url' => $this->safeTrackingUrl($shipment->tracking_url),
            'status' => $shipment->status->value,
            'status_label' => $this->statusLabel($shipment->status->value),
            'shipped_at' => $shipment->shipped_at?->toIso8601String(),
            'delivered_at' => $shipment->delivered_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<array{key: string, label: string, at: string, at_formatted: string}>
     */
    private function timeline(Order $order): array
    {
        $events = [
            'placed_at' => 'Order placed',
            'confirmed_at' => 'Confirmed',
            'processing_at' => 'Processing',
            'packed_at' => 'Packed',
            'shipped_at' => 'Shipped',
            'delivered_at' => 'Delivered',
            'cancelled_at' => 'Cancelled',
            'refunded_at' => 'Refunded',
            'restocked_at' => 'Restocked',
        ];

        $timeline = [];

        foreach ($events as $field => $label) {
            $value = $order->{$field};

            if ($value !== null) {
                $timeline[] = [
                    'key' => $field,
                    'label' => $label,
                    'at' => $value->toIso8601String(),
                    'at_formatted' => $value->format('M j, Y g:i A'),
                ];
            }
        }

        return $timeline;
    }

    private function instructionsFor(Order $order, ?Payment $payment): ?string
    {
        if ($payment === null || $payment->status !== PaymentStatus::Pending) {
            return null;
        }

        $gateway = $this->gateways->findAny($payment->method->value);

        if ($gateway === null) {
            return null;
        }

        $instructions = $gateway->instructions($order);

        return is_string($instructions) && trim($instructions) !== '' ? $instructions : null;
    }

    private function safeTrackingUrl(?string $url): ?string
    {
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }

    private function statusLabel(string $value): string
    {
        return ucfirst(str_replace('_', ' ', $value));
    }
}
