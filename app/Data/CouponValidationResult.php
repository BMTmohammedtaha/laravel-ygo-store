<?php

namespace App\Data;

use App\Models\Coupon;

final readonly class CouponValidationResult
{
    public function __construct(
        public bool $ok,
        public ?Coupon $coupon = null,
        public ?string $reason = null,
        public ?string $message = null,
        public int $discountCents = 0,
        public int $eligibleSubtotalCents = 0,
    ) {}

    public static function valid(Coupon $coupon, int $discountCents, int $eligibleSubtotalCents): self
    {
        return new self(true, $coupon, null, null, $discountCents, $eligibleSubtotalCents);
    }

    public static function invalid(string $reason, string $message, ?Coupon $coupon = null): self
    {
        return new self(false, $coupon, $reason, $message);
    }

    public function isValid(): bool
    {
        return $this->ok;
    }

    /**
     * @return array{ok: bool, coupon: Coupon|null, reason: string|null, message: string|null, discount_cents: int, eligible_subtotal_cents: int}
     */
    public function toArray(): array
    {
        return [
            'ok' => $this->ok,
            'coupon' => $this->coupon,
            'reason' => $this->reason,
            'message' => $this->message,
            'discount_cents' => $this->discountCents,
            'eligible_subtotal_cents' => $this->eligibleSubtotalCents,
        ];
    }
}
