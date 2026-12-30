<?php

namespace App\Actions\Checkout;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Card;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, Cart $cart, array $data = []): Order
    {
        return DB::transaction(function () use ($user, $cart, $data): Order {
            $lockedCart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $cartItems = $lockedCart->items()->orderBy('product_id')->lockForUpdate()->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is empty.',
                ]);
            }

            $productIds = $cartItems->pluck('product_id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
            $products = Product::withTrashed()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id')
                ->load('singleDetail.cardPrinting.card');

            $reserved = $this->pendingReservedQuantities($productIds);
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

                if ($product->status !== ProductStatus::Active || $product->stock_quantity <= 0) {
                    throw ValidationException::withMessages([
                        'cart' => "{$product->name} is no longer available for purchase.",
                    ]);
                }

                if ($card !== null && $card->status !== Card::STATUS_ACTIVE) {
                    throw ValidationException::withMessages([
                        'cart' => "{$product->name} is no longer available for purchase.",
                    ]);
                }

                $quantity = (int) $cartItem->quantity;
                $available = (int) $product->stock_quantity - ($reserved[$product->id] ?? 0);

                if ($quantity < 1 || $quantity > $available) {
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

            $shipping = $this->addressFromInput($data['shipping'] ?? [], $user);
            $method = PaymentMethod::tryFrom((string) ($data['payment_method'] ?? '')) ?? PaymentMethod::Manual;
            $grandTotal = $subtotal;

            $order = Order::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'phone' => $shipping['phone'],
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
                'currency' => $lockedCart->currency,
                'subtotal_cents' => $subtotal,
                'discount_total_cents' => 0,
                'shipping_total_cents' => 0,
                'tax_total_cents' => 0,
                'grand_total_cents' => $grandTotal,
                'customer_note' => isset($data['customer_note']) ? (string) $data['customer_note'] : null,
                'placed_at' => now(),
            ]);

            $shipping['order_id'] = $order->id;
            $shipping['type'] = 'shipping';
            OrderAddress::create($shipping);

            if (! empty($data['billing']) && is_array($data['billing']) && ! ($data['billing_same_as_shipping'] ?? true)) {
                $billing = $this->addressFromInput($data['billing'], $user);
                $billing['order_id'] = $order->id;
                $billing['type'] = 'billing';
                OrderAddress::create($billing);
            }

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                /** @var Card|null $card */
                $card = $line['card'];

                OrderItem::create([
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
                    'product_snapshot' => [
                        'card_name' => $card?->name,
                        'card_slug' => $card?->slug,
                        'card_type' => $card?->card_type->value,
                        'image_path' => $card->image_path ?? $product->images()->first()?->path,
                    ],
                ]);

                if ($product->status === ProductStatus::Active) {
                    $product->status = ProductStatus::PendingPurchase;
                    $product->save();
                }

                if ($card !== null && $card->status === Card::STATUS_ACTIVE) {
                    $card->status = Card::STATUS_PENDING_PURCHASE;
                    $card->save();
                }
            }

            Payment::create([
                'order_id' => $order->id,
                'method' => $method,
                'gateway' => $method->value,
                'status' => PaymentStatus::Pending,
                'amount_cents' => $grandTotal,
                'currency' => $lockedCart->currency,
            ]);

            $lockedCart->items()->delete();

            return $order->load(['items', 'addresses', 'payments']);
        });
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, int>
     */
    private function pendingReservedQuantities(array $productIds): array
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', ' =>', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Pending->value)
            ->whereIn('order_items.product_id', $productIds)
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as reserved')
            ->pluck('reserved', 'product_id')
            ->map(fn ($quantity): int => (int) $quantity)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function addressFromInput(array $input, User $user): array
    {
        $name = trim((string) ($input['first_name'] ?? $user->name));
        $parts = preg_split('/\s+/', $name, 2) ?: [$name];
        $first = $parts[0] !== '' ? $parts[0] : 'Customer';
        $last = (string) ($input['last_name'] ?? ($parts[1] ?? ''));

        return [
            'first_name' => $first,
            'last_name' => $last,
            'company' => $input['company'] ?? null,
            'phone' => $input['phone'] ?? null,
            'line_1' => (string) ($input['line_1'] ?? ''),
            'line_2' => $input['line_2'] ?? null,
            'city' => (string) ($input['city'] ?? ''),
            'state' => $input['state'] ?? null,
            'postal_code' => (string) ($input['postal_code'] ?? ''),
            'country' => strtoupper((string) ($input['country'] ?? 'US')) ?: 'US',
        ];
    }
}
