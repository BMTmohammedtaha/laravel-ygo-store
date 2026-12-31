<?php

namespace App\Http\Middleware;

use App\Services\Cart\CartManager;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ShareCart
{
    public function __construct(private readonly CartManager $carts) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*')) {
            return $next($request);
        }

        Inertia::share('cart', function () use ($request): array {
            $cart = $this->carts->current($request, create: false);

            return [
                'count' => $cart === null ? 0 : (int) $cart->items()->sum('quantity'),
            ];
        });

        return $next($request);
    }
}
