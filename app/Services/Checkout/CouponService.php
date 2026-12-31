<?php

namespace App\Services\Checkout;

use App\Data\CouponValidationResult;
use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;

class CouponService
{
    public const SESSION_KEY = 'checkout.coupon_code';

    public function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    public function validateCode(string $code, User $user, Cart $cart): CouponValidationResult
    {
        $normalized = $this->normalizeCode($code);

        if ($normalized === '') {
            return CouponValidationResult::invalid('invalid', 'Enter a coupon code.');
        }

        $coupon = Coupon::query()->where('code', $normalized)->first();

        if ($coupon === null) {
            return CouponValidationResult::invalid('invalid', 'This coupon code is not valid.');
        }

        return $this->validate($coupon, $user, $cart);
    }

    public function validate(Coupon $coupon, User $user, Cart $cart): CouponValidationResult
    {
        if (! $coupon->is_active) {
            return CouponValidationResult::invalid('inactive', 'This coupon is no longer active.', $coupon);
        }

        $now = now();

        if ($coupon->starts_at !== null && $now->lt($coupon->starts_at)) {
            return CouponValidationResult::invalid('not_started', 'This coupon is not active yet.', $coupon);
        }

        if ($coupon->expires_at !== null && $now->gt($coupon->expires_at)) {
            return CouponValidationResult::invalid('expired', 'This coupon has expired.', $coupon);
        }

        if ($coupon->usage_limit !== null && $this->usageCount($coupon) >= $coupon->usage_limit) {
            return CouponValidationResult::invalid('usage_limit', 'This coupon has reached its usage limit.', $coupon);
        }

        if ($coupon->per_user_limit !== null && $this->usageCount($coupon, $user->id) >= $coupon->per_user_limit) {
            return CouponValidationResult::invalid('user_limit', 'You have already used this coupon.', $coupon);
        }

        $lines = $this->cartLines($cart);
        $subtotal = $this->subtotal($lines);

        if ($coupon->min_order_cents !== null && $subtotal < $coupon->min_order_cents) {
            return CouponValidationResult::invalid(
                'min_order',
                'This coupon requires a minimum order of '.Money::format($coupon->min_order_cents, $cart->currency).'.',
                $coupon,
            );
        }

        $eligible = $this->eligibleSubtotal($coupon, $lines);

        if ($eligible <= 0) {
            return CouponValidationResult::invalid('no_eligible_items', 'Your cart has no items eligible for this coupon.', $coupon);
        }

        $discount = $this->discountForEligibleSubtotal($coupon, $eligible);
        $discount = min($discount, $subtotal);

        return CouponValidationResult::valid($coupon, $discount, $eligible);
    }

    /**
     * @return array{eligible_subtotal_cents: int, discount_cents: int}
     */
    public function discountFor(Coupon $coupon, Cart $cart): array
    {
        $lines = $this->cartLines($cart);
        $subtotal = $this->subtotal($lines);
        $eligible = $this->eligibleSubtotal($coupon, $lines);
        $discount = $eligible > 0 ? min($this->discountForEligibleSubtotal($coupon, $eligible), $subtotal) : 0;

        return [
            'eligible_subtotal_cents' => $eligible,
            'discount_cents' => $discount,
        ];
    }

    public function usageCount(Coupon $coupon, ?int $userId = null): int
    {
        $query = CouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->whereHas('order', fn ($orderQuery) => $orderQuery->where('status', '!=', OrderStatus::Cancelled->value));

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        return $query->count();
    }

    public function recordUsage(Coupon $coupon, Order $order, ?User $user, int $discountCents): CouponUsage
    {
        return CouponUsage::query()->create([
            'coupon_id' => $coupon->id,
            'user_id' => $user->id ?? $order->user_id,
            'order_id' => $order->id,
            'discount_cents' => max(0, $discountCents),
            'used_at' => now(),
        ]);
    }

    public function applyToSession(string $code): void
    {
        session()->put(self::SESSION_KEY, $this->normalizeCode($code));
    }

    public function appliedCode(): ?string
    {
        $code = session(self::SESSION_KEY);

        return is_string($code) && trim($code) !== '' ? $this->normalizeCode($code) : null;
    }

    public function appliedCoupon(): ?Coupon
    {
        $code = $this->appliedCode();

        return $code === null ? null : Coupon::query()->where('code', $code)->first();
    }

    public function removeFromSession(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function discountForEligibleSubtotal(Coupon $coupon, int $eligibleSubtotalCents): int
    {
        if ($eligibleSubtotalCents <= 0) {
            return 0;
        }

        $discount = match ($coupon->type) {
            CouponType::Fixed => $coupon->value,
            CouponType::Percentage => Money::roundDiv($eligibleSubtotalCents * $coupon->value, 10000),
        };

        if ($coupon->max_discount_cents !== null) {
            $discount = min($discount, $coupon->max_discount_cents);
        }

        return max(0, min($discount, $eligibleSubtotalCents));
    }

    /**
     * @return Collection<int, CartItem>
     */
    public function cartLines(Cart $cart): Collection
    {
        return $cart->items()
            ->with(['product' => fn ($query) => $query->withTrashed()])
            ->orderBy('product_id')
            ->get();
    }

    /**
     * @param  iterable<CartItem>  $lines
     */
    public function subtotal(iterable $lines): int
    {
        $subtotal = 0;

        foreach ($lines as $line) {
            $product = $line->product;

            if ($product instanceof Product) {
                $subtotal += (int) $product->price_cents * (int) $line->quantity;
            }
        }

        return $subtotal;
    }

    /**
     * @param  iterable<CartItem>  $lines
     */
    public function eligibleSubtotal(Coupon $coupon, iterable $lines): int
    {
        $productIds = $coupon->scope === CouponScope::Products
            ? $coupon->products()->pluck('products.id')->map(fn ($id): int => (int) $id)->all()
            : [];
        $categoryIds = $coupon->scope === CouponScope::Categories
            ? $coupon->categories()->pluck('product_categories.id')->map(fn ($id): int => (int) $id)->all()
            : [];

        $eligible = 0;

        foreach ($lines as $line) {
            $product = $line->product;

            if (! $product instanceof Product) {
                continue;
            }

            $matches = match ($coupon->scope) {
                CouponScope::All => true,
                CouponScope::Products => in_array((int) $product->id, $productIds, true),
                CouponScope::Categories => $product->category_id !== null && in_array((int) $product->category_id, $categoryIds, true),
            };

            if ($matches) {
                $eligible += (int) $product->price_cents * (int) $line->quantity;
            }
        }

        return $eligible;
    }
}
