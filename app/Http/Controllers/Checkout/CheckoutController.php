<?php

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\PlaceOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\PlaceOrderRequest;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Services\Cart\CartCalculator;
use App\Services\Checkout\CheckoutCalculator;
use App\Services\Checkout\CouponService;
use App\Services\Payments\PaymentGatewayManager;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly PlaceOrder $placeOrder,
        private readonly CheckoutCalculator $calculator,
        private readonly CouponService $coupons,
        private readonly CartCalculator $cartCalculator,
        private readonly PaymentGatewayManager $gateways,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $cart = Cart::forUser($user);
        $cartPayload = $this->cartCalculator->handle($cart);

        if ($cartPayload['items'] === [] || $cartPayload['has_blocking_issues']) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $cartPayload['items'] === []
                    ? 'Your cart is empty.'
                    : 'Some items in your cart need attention before checkout.',
            ]);

            return redirect()->route('cart.show');
        }

        $addresses = Address::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_default_shipping')
            ->orderByDesc('is_default_billing')
            ->orderByDesc('id')
            ->get();

        $shippingMethods = ShippingMethod::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $selectedMethod = null;
        $requestedMethodId = $request->integer('shipping_method_id');

        if ($requestedMethodId > 0) {
            $selectedMethod = $shippingMethods->firstWhere('id', $requestedMethodId);
        }

        $selectedMethod ??= $shippingMethods->first();

        $coupon = null;
        $appliedCode = $this->coupons->appliedCode();

        if ($appliedCode !== null) {
            $validation = $this->coupons->validateCode($appliedCode, $user, $cart);

            if ($validation->ok && $validation->coupon !== null) {
                $coupon = $validation->coupon;
            } else {
                $this->coupons->removeFromSession();
                Inertia::flash('toast', [
                    'type' => 'error',
                    'message' => $validation->message ?? 'Your coupon is no longer valid.',
                ]);
            }
        }

        $quote = $this->calculator->quote($cart, $selectedMethod, $coupon);
        $currency = $cart->currency;
        $placeholderOrder = new Order(['currency' => $currency, 'grand_total_cents' => 0]);

        $paymentMethods = collect($this->gateways->enabled())->map(fn ($gateway): array => [
            'key' => $gateway->key(),
            'name' => $gateway->name(),
            'instructions' => $gateway->instructions($placeholderOrder),
        ])->values()->all();

        $couponProps = $coupon === null ? null : [
            'id' => $coupon->id,
            'code' => $coupon->code,
            'description' => $coupon->description,
            'type' => $coupon->type->value,
            'value' => $coupon->value,
            'discount_cents' => (int) $quote['discount_total_cents'],
            'discount_formatted' => $quote['discount_total_formatted'],
            'discount_formatted_short' => Money::format((int) $quote['discount_total_cents'], $currency),
        ];

        return Inertia::render('storefront/checkout', [
            'addresses' => $addresses->map(fn (Address $address): array => [
                'id' => $address->id,
                'label' => $address->label,
                'first_name' => $address->first_name,
                'last_name' => $address->last_name,
                'company' => $address->company,
                'phone' => $address->phone,
                'line_1' => $address->line_1,
                'line_2' => $address->line_2,
                'city' => $address->city,
                'state' => $address->state,
                'postal_code' => $address->postal_code,
                'country' => $address->country,
                'is_default_shipping' => $address->is_default_shipping,
                'is_default_billing' => $address->is_default_billing,
            ])->all(),
            'shippingMethods' => $shippingMethods->map(fn (ShippingMethod $method): array => [
                'id' => $method->id,
                'name' => $method->name,
                'code' => $method->code,
                'description' => $method->description,
                'rate_cents' => $method->rate_cents,
                'free_over_cents' => $method->free_over_cents,
                'rate_formatted' => Money::format($method->rate_cents, $currency),
                'free_over_formatted' => $method->free_over_cents === null
                    ? null
                    : Money::format($method->free_over_cents, $currency),
            ])->all(),
            'paymentMethods' => $paymentMethods,
            'coupon' => $couponProps,
            'quote' => $quote,
            'cart' => $cartPayload,
            'items' => $cartPayload['items'],
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'selectedShippingMethodId' => $selectedMethod?->id,
            'meta' => [
                'title' => 'Checkout',
                'description' => 'Complete your order securely.',
            ],
        ]);
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        $user = $request->user();
        $cart = Cart::forUser($user);
        $result = $this->coupons->validateCode((string) $validated['code'], $user, $cart);

        if (! $result->ok || $result->coupon === null) {
            throw ValidationException::withMessages([
                'code' => $result->message ?? 'This coupon code is not valid.',
            ]);
        }

        $this->coupons->applyToSession($result->coupon->code);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Coupon applied.']);

        return back();
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->coupons->removeFromSession();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Coupon removed.']);

        return back();
    }

    public function store(PlaceOrderRequest $request): RedirectResponse
    {
        $user = $request->user();
        $cart = Cart::forUser($user);
        $cartPayload = $this->cartCalculator->handle($cart);

        if ($cartPayload['items'] === [] || $cartPayload['has_blocking_issues']) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $cartPayload['items'] === []
                    ? 'Your cart is empty.'
                    : 'Some items in your cart need attention before checkout.',
            ]);

            return redirect()->route('cart.show');
        }

        $order = $this->placeOrder->handle($user, $cart, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Order placed successfully.']);

        return redirect()->route('orders.confirmation', $order);
    }
}
