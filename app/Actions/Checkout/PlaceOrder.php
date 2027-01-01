<?php

namespace App\Actions\Checkout;

use App\Data\PlaceOrderData;
use App\Enums\AddressType;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Jobs\SendProductOwnerOrderNotifications;
use App\Models\Address;
use App\Models\Card;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\ZrDesk;
use App\Notifications\OrderConfirmation;
use App\Services\ActivityLogger;
use App\Services\Checkout\AddressService;
use App\Services\Checkout\CheckoutCalculator;
use App\Services\Checkout\CouponService;
use App\Services\Content\StoreSettingService;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\OrderItemSnapshotBuilder;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Shipping\ZRExpressShippingQuotes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    public function __construct(
        private readonly AddressService $addresses,
        private readonly CheckoutCalculator $calculator,
        private readonly CouponService $coupons,
        private readonly InventoryService $inventory,
        private readonly PaymentGatewayManager $gateways,
        private readonly OrderItemSnapshotBuilder $snapshots,
        private readonly ActivityLogger $activityLog,
        private readonly ZRExpressShippingQuotes $zrQuotes,
    ) {}

    /**
     * @param  PlaceOrderData|array<string, mixed>  $data
     */
    public function handle(User $user, Cart $cart, PlaceOrderData|array $data = []): Order
    {
        $payload = $data instanceof PlaceOrderData ? $data : PlaceOrderData::fromArray($data);

        return DB::transaction(function () use ($user, $cart, $payload): Order {
            $lockedCart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $cartItems = $lockedCart->items()->orderBy('product_id')->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            $productIds = $cartItems->pluck('product_id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
            $products = Product::withTrashed()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id')
                ->load(['images', 'owner', 'singleDetail.cardPrinting.card']);

            $cartItems = $lockedCart->items()->orderBy('product_id')->lockForUpdate()->get();
            $lines = [];
            $subtotal = 0;

            foreach ($cartItems->sortBy('product_id') as $cartItem) {
                $product = $products->get($cartItem->product_id);

                if (! $product instanceof Product || $product->trashed()) {
                    throw ValidationException::withMessages([
                        'cart' => 'One of the products in your cart is no longer available.',
                    ]);
                }

                $card = $product->card();
                $quantity = (int) $cartItem->quantity;

                if (! $product->status->isPurchasable() || $product->stock_quantity <= 0) {
                    throw ValidationException::withMessages([
                        'cart' => "{$product->name} is no longer available for purchase.",
                    ]);
                }

                if ($card !== null && ! $card->isVisiblePublicly()) {
                    throw ValidationException::withMessages([
                        'cart' => "{$product->name} is no longer available for purchase.",
                    ]);
                }

                if ($quantity < 1 || $quantity > (int) $product->stock_quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "{$product->name} does not have enough stock available.",
                    ]);
                }

                $unitPrice = (int) $product->price_cents;
                $lineTotal = $unitPrice * $quantity;
                $subtotal += $lineTotal;

                $lines[] = [
                    'product' => $product,
                    'card' => $card,
                    'quantity' => $quantity,
                    'unit_price_cents' => $unitPrice,
                    'line_total_cents' => $lineTotal,
                ];
            }

            $method = ShippingMethod::query()
                ->whereKey($payload->shippingMethodId)
                ->where('is_active', true)
                ->first();

            if ($method === null) {
                throw ValidationException::withMessages([
                    'shipping_method_id' => 'The selected shipping method is not available.',
                ]);
            }

            $gateway = $this->gateways->resolve($payload->paymentMethod);

            $resolved = $this->addresses->resolveCheckoutAddresses($user, $payload->toArray());
            $shipping = $resolved['shipping'];
            $billing = $resolved['billing'];

            $baladiyaId = $payload->shippingAddressId !== null
                ? (int) Address::query()->where('user_id', $user->id)->whereKey($payload->shippingAddressId)->value('baladiya_id')
                : (int) ($payload->shipping['baladiya_id'] ?? 0);
            $wilayaId = $baladiyaId > 0 ? (int) \App\Models\Baladiya::query()->whereKey($baladiyaId)->value('wilaya_id') : 0;
            if ($method->code === 'free-shipping') {
                $eligibleWilayas = array_map('intval', (array) app(StoreSettingService::class)->get('shipping.free_wilaya_ids', []));
                if ($wilayaId === 0 || ! in_array($wilayaId, $eligibleWilayas, true)) {
                    throw ValidationException::withMessages(['shipping_method_id' => 'Free shipping is not available for this destination.']);
                }
            }
            $deskSnapshot = null;
            if ($payload->deliveryType === 'stopdesk') {
                $desk = $payload->zrDeskId === null ? null : ZrDesk::query()->whereKey($payload->zrDeskId)->where('active', true)->where('wilaya_id', $wilayaId)->where(fn ($query) => $query->whereNull('baladiya_id')->orWhere('baladiya_id', $baladiyaId))->first();
                if ($desk === null || $method->code !== 'zr-express') {
                    throw ValidationException::withMessages(['zr_desk_id' => 'Choose an available ZR Express stop desk for this destination.']);
                }
                $deskSnapshot = ['id' => $desk->id, 'zr_hub_id' => $desk->zr_hub_id, 'pickup_point_name' => $desk->pickup_point_name, 'wilaya_id' => $desk->wilaya_id, 'baladiya_id' => $desk->baladiya_id, 'active' => $desk->active, 'synced_at' => $desk->synced_at?->toISOString()];
            }

            $shippingOverride = null;
            if ($method->code === 'zr-express') {
                $baladiyaId = $payload->shippingAddressId !== null
                    ? (int) Address::query()->where('user_id', $user->id)->whereKey($payload->shippingAddressId)->value('baladiya_id')
                    : (int) ($payload->shipping['baladiya_id'] ?? 0);

                $shippingOverride = $this->zrQuotes->activeForOrder($user, $lockedCart, $method, $baladiyaId, $payload->deliveryType === 'stopdesk' ? 'pickup-point' : 'home');
            }

            $coupon = null;
            $couponCode = $this->coupons->appliedCode();

            if ($couponCode !== null) {
                $coupon = Coupon::query()->where('code', $couponCode)->lockForUpdate()->first();

                if ($coupon === null) {
                    throw ValidationException::withMessages([
                        'coupon_code' => 'This coupon code is not valid.',
                    ]);
                }

                $validation = $this->coupons->validate($coupon, $user, $lockedCart);

                if (! $validation->ok) {
                    throw ValidationException::withMessages([
                        'coupon_code' => $validation->message ?? 'This coupon is not valid.',
                    ]);
                }
            }

            $quote = $this->calculator->quote($lockedCart, $method, $coupon, $shippingOverride);

            if ((int) $quote['subtotal_cents'] !== $subtotal) {
                throw ValidationException::withMessages([
                    'cart' => 'Cart prices changed. Please review your cart and try again.',
                ]);
            }

            $order = $this->createOrder($user, $lockedCart, $payload, $quote, $shipping, $method, $coupon, $deskSnapshot);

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

            $lineTotalSum = 0;

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                /** @var Card|null $card */
                $card = $line['card'];

                $lineTotalSum += $line['line_total_cents'];

                $ownerEmail = $product->owner?->email;
                if ($product->owner_id === null) {
                    $ownerEmail = (string) (app(StoreSettingService::class)->get('notifications.admin_email') ?: config('mail.from.address'));
                }

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'card_id' => $card?->id,
                    'product_name' => $product->name,
                    'product_slug' => $product->slug,
                    'sku' => $product->sku,
                    'product_type' => $product->type,
                    'unit_price_cents' => $line['unit_price_cents'],
                    'quantity' => $line['quantity'],
                    'line_total_cents' => $line['line_total_cents'],
                    'product_snapshot' => $this->snapshots->build($product),
                    'owner_name_snapshot' => $product->owner_id === null ? 'Platform Admin' : $product->owner->name,
                    'owner_email_snapshot' => $ownerEmail,
                    'owner_user_id_snapshot' => $product->owner_id,
                ]);

                $this->inventory->decrement(
                    product: $product,
                    quantity: $line['quantity'],
                    type: InventoryMovementType::Sale,
                    reason: 'Order '.$order->order_number,
                    reference: $order,
                    user: $user,
                );

                if ($product->status === ProductStatus::Active) {
                    $product->status = ProductStatus::PendingPurchase;
                    $product->save();
                }

                if ($card !== null && $card->status === Card::STATUS_ACTIVE) {
                    $card->status = Card::STATUS_PENDING_PURCHASE;
                    $card->save();
                }
            }

            if ($lineTotalSum !== (int) $quote['subtotal_cents']) {
                throw ValidationException::withMessages([
                    'cart' => 'Cart totals could not be validated.',
                ]);
            }

            $gateway->createPayment($order);

            if ($coupon !== null) {
                $this->coupons->recordUsage($coupon, $order, $user, (int) $quote['discount_total_cents']);
            }

            $lockedCart->items()->delete();

            $this->activityLog->log('order.placed', 'Order '.$order->order_number.' placed.', $order, [
                'order_number' => $order->order_number,
                'grand_total_cents' => $order->grand_total_cents,
                'payment_method' => $payload->paymentMethod,
            ]);

            DB::afterCommit(function () use ($order): void {
                $this->coupons->removeFromSession();
                SendProductOwnerOrderNotifications::dispatch($order->id)->afterCommit();
                Notification::route('mail', $order->email)->notify(new OrderConfirmation($order));
            });

            return $order->load(['items', 'addresses', 'payments']);
        });
    }

    /**
     * @param  array<string, mixed>  $quote
     * @param  array<string, mixed>  $shipping
     */
    private function createOrder(
        User $user,
        Cart $cart,
        PlaceOrderData $payload,
        array $quote,
        array $shipping,
        ShippingMethod $method,
        ?Coupon $coupon,
        ?array $deskSnapshot,
    ): Order {
        $attributes = [
            'user_id' => $user->id,
            'email' => $user->email,
            'phone' => $shipping['phone'] ?? $user->phone,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'currency' => $cart->currency,
            'subtotal_cents' => (int) $quote['subtotal_cents'],
            'discount_total_cents' => (int) $quote['discount_total_cents'],
            'shipping_total_cents' => (int) $quote['shipping_total_cents'],
            'tax_total_cents' => (int) $quote['tax_total_cents'],
            'grand_total_cents' => (int) $quote['grand_total_cents'],
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
            'shipping_method_id' => $method->id,
            'shipping_method_name' => $method->name,
            'delivery_type' => $payload->deliveryType,
            'zr_stopdesk_snapshot' => $deskSnapshot,
            'customer_note' => $payload->customerNote,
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
