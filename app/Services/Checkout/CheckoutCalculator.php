<?php

namespace App\Services\Checkout;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\ShippingMethod;
use App\Services\Content\StoreSettingService;
use App\Support\Money;

class CheckoutCalculator
{
    public function __construct(
        private readonly CouponService $coupons,
        private readonly StoreSettingService $settings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function calculate(Cart $cart, ?ShippingMethod $method = null, ?Coupon $coupon = null): array
    {
        return $this->quote($cart, $method, $coupon);
    }

    /**
     * @return array<string, mixed>
     */
    public function quote(Cart $cart, ?ShippingMethod $method = null, ?Coupon $coupon = null, ?int $shippingAmountOverride = null): array
    {
        $lines = $this->coupons->cartLines($cart);
        $subtotal = $this->coupons->subtotal($lines);
        $discount = 0;
        $eligibleSubtotal = $subtotal;

        if ($coupon !== null) {
            $result = $this->coupons->discountFor($coupon, $cart);
            $discount = $result['discount_cents'];
            $eligibleSubtotal = $result['eligible_subtotal_cents'];
        }

        $discount = max(0, min($discount, $subtotal));
        $discountedMerchandise = $subtotal - $discount;

        $shippingIsFree = false;
        $shipping = 0;

        if ($method !== null) {
            $shippingIsFree = $shippingAmountOverride === null
                && ($method->code === 'free-shipping'
                    || ($method->free_over_cents !== null && $discountedMerchandise >= $method->free_over_cents));
            $shipping = $shippingAmountOverride !== null
                ? max(0, $shippingAmountOverride)
                : ($shippingIsFree ? 0 : max(0, (int) $method->rate_cents));
        }

        $taxEnabled = (bool) $this->settings->get('tax.enabled', false);
        $taxRateBps = max(0, (int) $this->settings->get('tax.rate_bps', 0));
        $taxInclusive = (bool) $this->settings->get('tax.prices_include_tax', false);
        $taxApplyToShipping = (bool) $this->settings->get('tax.apply_to_shipping', false);

        $taxBase = $discountedMerchandise + ($taxApplyToShipping ? $shipping : 0);
        $tax = 0;

        if ($taxEnabled && $taxRateBps > 0) {
            if ($taxInclusive) {
                $net = Money::roundDiv($taxBase * 10000, 10000 + $taxRateBps);
                $tax = max(0, $taxBase - $net);
            } else {
                $tax = Money::roundDiv($taxBase * $taxRateBps, 10000);
            }
        }

        $grandTotal = $taxInclusive && $taxEnabled
            ? $discountedMerchandise + $shipping
            : $discountedMerchandise + $shipping + $tax;

        if (! $taxEnabled) {
            $grandTotal = $discountedMerchandise + $shipping;
        }

        $currency = $cart->currency;

        return [
            'subtotal_cents' => $subtotal,
            'eligible_subtotal_cents' => $eligibleSubtotal,
            'discount_total_cents' => $discount,
            'discounted_merchandise_cents' => $discountedMerchandise,
            'shipping_total_cents' => $shipping,
            'shipping_is_free' => $shippingIsFree,
            'shipping_method_id' => $method?->id,
            'shipping_method_name' => $method?->name,
            'tax_total_cents' => $tax,
            'tax_rate_bps' => $taxRateBps,
            'tax_inclusive' => $taxInclusive,
            'tax_enabled' => $taxEnabled,
            'tax_apply_to_shipping' => $taxApplyToShipping,
            'grand_total_cents' => $grandTotal,
            'currency' => $currency,
            'subtotal_formatted' => Money::format($subtotal, $currency),
            'discount_total_formatted' => Money::format($discount, $currency),
            'discounted_merchandise_formatted' => Money::format($discountedMerchandise, $currency),
            'shipping_total_formatted' => Money::format($shipping, $currency),
            'tax_total_formatted' => Money::format($tax, $currency),
            'grand_total_formatted' => Money::format($grandTotal, $currency),
            'coupon' => $coupon === null ? null : [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'description' => $coupon->description,
                'type' => $coupon->type->value,
                'value' => $coupon->value,
            ],
        ];
    }
}
