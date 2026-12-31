<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\User;
use App\Services\Content\StoreSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

class CartManager
{
    public const COOKIE_NAME = 'cart_token';

    public const COOKIE_MINUTES = 60 * 24 * 30;

    public const TOKEN_LENGTH = 48;

    public function __construct(private readonly StoreSettingService $settings) {}

    public function currency(): string
    {
        $code = $this->settings->get('currency.code', 'DZD');

        return is_string($code) && strlen(trim($code)) === 3 ? strtoupper(trim($code)) : 'DZD';
    }

    public function current(Request $request, bool $create = true): ?Cart
    {
        $user = $request->user();

        if ($user instanceof User) {
            return $create ? $this->forUser($user) : Cart::query()->where('user_id', $user->getKey())->first();
        }

        $raw = $this->tokenFromRequest($request);

        if ($raw !== null) {
            $cart = Cart::query()
                ->where('token', self::hashToken($raw))
                ->whereNull('user_id')
                ->first();

            if ($cart !== null) {
                return $cart;
            }
        }

        return $create ? $this->createGuest($request) : null;
    }

    public function forUser(User $user): Cart
    {
        return Cart::forUser($user);
    }

    public function createGuest(Request $request): Cart
    {
        $raw = Str::random(self::TOKEN_LENGTH);

        $cart = Cart::query()->create([
            'user_id' => null,
            'token' => self::hashToken($raw),
            'currency' => $this->currency(),
        ]);

        Cookie::queue($this->guestCookie($raw));

        return $cart;
    }

    public function tokenFromRequest(Request $request): ?string
    {
        $raw = $request->cookie(self::COOKIE_NAME);

        return is_string($raw) && trim($raw) !== '' ? $raw : null;
    }

    public function clearGuestCookie(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE_NAME));
    }

    public static function hashToken(string $raw): string
    {
        return hash('sha256', $raw);
    }

    public function guestCookie(string $raw): SymfonyCookie
    {
        return cookie(
            name: self::COOKIE_NAME,
            value: $raw,
            minutes: self::COOKIE_MINUTES,
            path: '/',
            domain: null,
            secure: app()->isProduction(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }
}
