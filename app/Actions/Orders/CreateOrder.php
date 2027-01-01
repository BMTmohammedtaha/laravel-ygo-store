<?php

namespace App\Actions\Orders;

use App\Enums\AddressType;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Jobs\SendProductOwnerOrderNotifications;
use App\Models\Baladiya;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Notifications\OrderConfirmation;
use App\Services\ActivityLogger;
use App\Services\Checkout\AddressService;
use App\Services\Content\StoreSettingService;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\OrderItemSnapshotBuilder;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Shipping\ZRExpressShippingQuotes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    public function __construct(
        private readonly AddressService $addresses,
        private readonly InventoryService $inventory,
        private readonly PaymentGatewayManager $gateways,
        private readonly OrderItemSnapshotBuilder $snapshots,
        private readonly ActivityLogger $activityLog,
        private readonly ZRExpressShippingQuotes $zrQuotes,
    ) {}

    /**
     * @param  array{customer: User, items: list<array{product_id: int, quantity: int, price_override_cents?: int}>, shipping_method_id: int, payment_method: string, delivery_type: string, shipping: array<string, mixed>, shipping_baladiya_id?: int|null, billing?: array<string, mixed>|null, customer_note?: string|null, admin_note?: string|null}  $data
     */
    public function handle(array $data): Order
    {
        $customer = $data['customer'];
        $items = $data['items'];

        return DB::transaction(function () use ($customer, $items, $data): Order {
            $products = Product::withTrashed()
                ->whereIn('id', array_column($items, 'product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $subtotal = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                if (! $product instanceof Product || $product->trashed()) {
                    throw ValidationException::withMessages([
                        'items' => 'One of the products is no longer available.',
                    ]);
                }

                if (! $product->status->isPurchasable()) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} is not available for purchase.",
                    ]);
                }

                $quantity = (int) $item['quantity'];

                if ($quantity < 1 || $quantity > (int) $product->stock_quantity) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} does not have enough stock available.",
                    ]);
                }

                $unitPrice = isset($item['price_override_cents'])
                    ? (int) $item['price_override_cents']
                    : (int) $product->price_cents;
                $lineTotal = $unitPrice * $quantity;
                $subtotal += $lineTotal;

                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price_cents' => $unitPrice,
                    'line_total_cents' => $lineTotal,
                ];
            }

            $method = ShippingMethod::query()
                ->whereKey($data['shipping_method_id'])
                ->where('is_active', true)
                ->first();

            if ($method === null) {
                throw ValidationException::withMessages([
                    'shipping_method_id' => 'The selected shipping method is not available.',
                ]);
            }

            $shippingRate = (int) $method->rate_cents;
            if ($method->code === 'zr-express') {
                $baladiyaId = $data['shipping_baladiya_id'] ?? null;
                if (! is_int($baladiyaId) || $baladiyaId < 1) {
                    throw ValidationException::withMessages([
                        'shipping.baladiya_id' => 'Choose a wilaya and baladiya before calculating ZR Express shipping.',
                    ]);
                }
                $baladiya = Baladiya::query()->find($baladiyaId);
                if (! $baladiya instanceof Baladiya) {
                    throw ValidationException::withMessages(['shipping.baladiya_id' => 'Choose a valid baladiya.']);
                }
                $deliveryType = $data['delivery_type'] === 'stopdesk' ? 'pickup-point' : 'home';
                $shippingRate = $this->zrQuotes->calculate($baladiya, $deliveryType)['amount_cents'];
            }
            $taxEnabled = (bool) app(StoreSettingService::class)->get('tax.enabled', false);
            $taxRateBps = max(0, (int) app(StoreSettingService::class)->get('tax.rate_bps', 0));
            $tax = $taxEnabled && $taxRateBps > 0
                ? max(0, (int) (($subtotal * $taxRateBps) / 10000))
                : 0;

            $discountTotal = 0;
            $shippingTotal = $shippingRate;
            $grandTotal = $subtotal - $discountTotal + $shippingTotal + $tax;

            $gateway = $this->gateways->resolve($data['payment_method']);

            $shipping = $this->addresses->snapshot($data['shipping']);
            $shipping['phone'] = $data['shipping']['phone'] ?? $customer->phone;

            $billing = null;
            if (isset($data['billing'])) {
                $billing = $this->addresses->snapshot($data['billing']);
                $billing['phone'] = $data['billing']['phone'] ?? $customer->phone;
            }

            $order = $this->createOrder(
                customer: $customer,
                lines: $lines,
                method: $method,
                shipping: $shipping,
                billing: $billing,
                subtotal: $subtotal,
                discountTotal: $discountTotal,
                shippingTotal: $shippingTotal,
                taxTotal: $tax,
                grandTotal: $grandTotal,
                customerNote: $data['customer_note'] ?? null,
                adminNote: $data['admin_note'] ?? null,
                deliveryType: $data['delivery_type'],
            );

            OrderAddress::query()->create([
                'order_id' => $order->id,
                'type' => AddressType::Shipping,
                ...$shipping,
            ]);

            if ($billing !== null) {
                OrderAddress::query()->create([
                    'order_id' => $order->id,
                    'type' => AddressType::Billing,
                    ...$billing,
                ]);
            }

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'card_id' => null,
                    'product_name' => $product->name,
                    'product_slug' => $product->slug,
                    'sku' => $product->sku,
                    'product_type' => $product->type,
                    'unit_price_cents' => $line['unit_price_cents'],
                    'quantity' => $line['quantity'],
                    'line_total_cents' => $line['line_total_cents'],
                    'product_snapshot' => $this->snapshots->build($product),
                    'owner_name_snapshot' => $product->owner_id === null ? 'Platform Admin' : $product->owner->name,
                    'owner_email_snapshot' => $product->owner_id === null
                        ? (string) app(StoreSettingService::class)->get('notifications.admin_email', config('mail.from.address'))
                        : $product->owner->email,
                    'owner_user_id_snapshot' => $product->owner_id,
                ]);

                $this->inventory->decrement(
                    product: $product,
                    quantity: $line['quantity'],
                    type: InventoryMovementType::Sale,
                    reason: 'Admin order '.$order->order_number,
                    reference: $order,
                    user: $customer,
                );

                if ($product->status === ProductStatus::Active) {
                    $product->status = ProductStatus::PendingPurchase;
                    $product->save();
                }
            }

            $gateway->createPayment($order);

            $this->activityLog->log(
                'order.created',
                'Admin order '.$order->order_number.' created for customer '.$customer->email,
                $order,
                [
                    'order_number' => $order->order_number,
                    'grand_total_cents' => $order->grand_total_cents,
                    'customer_id' => $customer->id,
                    'payment_method' => $data['payment_method'],
                ],
            );

            DB::afterCommit(function () use ($order): void {
                SendProductOwnerOrderNotifications::dispatch($order->id)->afterCommit();
                Notification::route('mail', $order->email)->notify(new OrderConfirmation($order));
            });

            return $order->load(['items', 'addresses', 'payments']);
        });
    }

    /**
     * @param  list<array{product: Product, quantity: int, unit_price_cents: int, line_total_cents: int}>  $lines
     * @param  array<string, mixed>  $shipping
     * @param  array<string, mixed>|null  $billing
     */
    private function createOrder(
        User $customer,
        array $lines,
        ShippingMethod $method,
        array $shipping,
        ?array $billing,
        int $subtotal,
        int $discountTotal,
        int $shippingTotal,
        int $taxTotal,
        int $grandTotal,
        ?string $customerNote,
        ?string $adminNote,
        string $deliveryType,
    ): Order {
        $attributes = [
            'user_id' => $customer->id,
            'email' => $customer->email,
            'phone' => $shipping['phone'] ?? $customer->phone,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'currency' => 'DZD',
            'subtotal_cents' => $subtotal,
            'discount_total_cents' => $discountTotal,
            'shipping_total_cents' => $shippingTotal,
            'tax_total_cents' => $taxTotal,
            'grand_total_cents' => $grandTotal,
            'coupon_id' => null,
            'coupon_code' => null,
            'shipping_method_id' => $method->id,
            'shipping_method_name' => $method->name,
            'delivery_type' => $deliveryType,
            'zr_stopdesk_snapshot' => null,
            'customer_note' => $customerNote,
            'admin_note' => $adminNote,
            'placed_at' => now(),
        ];

        $lastException = null;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $orderNumber = Order::generateOrderNumber();

            if (Order::query()->where('order_number', $orderNumber)->exists()) {
                continue;
            }

            try {
                return Order::query()->create([
                    ...$attributes,
                    'order_number' => $orderNumber,
                ]);
            } catch (QueryException $exception) {
                $lastException = $exception;
            }
        }

        throw $lastException ?? ValidationException::withMessages([
            'order' => 'Could not generate a unique order number. Please try again.',
        ]);
    }
}
