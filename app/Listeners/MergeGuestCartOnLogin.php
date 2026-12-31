<?php

namespace App\Listeners;

use App\Actions\Cart\MergeGuestCart;
use App\Models\User;
use App\Services\Cart\CartManager;
use Illuminate\Auth\Events\Login;
use Inertia\Inertia;

class MergeGuestCartOnLogin
{
    public function __construct(
        private readonly CartManager $carts,
        private readonly MergeGuestCart $mergeGuestCart,
    ) {}

    public function handle(Login $event): void
    {
        $raw = $this->carts->tokenFromRequest(request());

        if ($raw === null) {
            return;
        }

        $user = $event->user;

        if ($user instanceof User) {
            $result = $this->mergeGuestCart->handle($user, $raw);

            if ($result['adjusted']) {
                Inertia::flash('toast', [
                    'type' => 'warning',
                    'message' => 'Some cart items were adjusted to match current availability.',
                ]);
            }
        }

        $this->carts->clearGuestCookie();
    }
}
