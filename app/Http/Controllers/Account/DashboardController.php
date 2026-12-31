<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Checkout\AddressService;
use App\Services\Wishlist\WishlistManager;
use App\Support\Orders\OrderPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly OrderPresenter $orders,
        private readonly WishlistManager $wishlists,
        private readonly AddressService $addresses,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $recentOrders = $user->orders()
            ->withCount('items')
            ->latest('placed_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Order $order): array => $this->orders->summary($order))
            ->values()
            ->all();

        $shipping = $user->addresses()->where('is_default_shipping', true)->orderBy('id')->first();
        $billing = $user->addresses()->where('is_default_billing', true)->orderBy('id')->first();

        return Inertia::render('account/dashboard', [
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            ],
            'recentOrders' => $recentOrders,
            'defaultShippingAddress' => $shipping === null ? null : $this->addresses->present($shipping),
            'defaultBillingAddress' => $billing === null ? null : $this->addresses->present($billing),
            'wishlistCount' => $this->wishlists->count($user),
            'meta' => [
                'title' => 'My Account',
                'description' => 'Overview of your account, orders, addresses, and wishlist.',
                'noindex' => true,
            ],
        ]);
    }
}
