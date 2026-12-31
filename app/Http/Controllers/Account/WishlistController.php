<?php

namespace App\Http\Controllers\Account;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\WishlistItem;
use App\Services\Wishlist\WishlistManager;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WishlistController extends Controller
{
    public function __construct(private readonly WishlistManager $wishlists) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $wishlist = $this->wishlists->find($user);
        $items = $wishlist === null
            ? collect()
            : $wishlist->items()
                ->with(['product' => function ($query): void {
                    /** @var Builder<Product> $query */
                    $query->withTrashed()->with([
                        'images',
                        'singleDetail.cardPrinting.card',
                        'singleDetail.cardPrinting.rarity',
                        'singleDetail.cardPrinting.set',
                        'singleDetail.cardPrinting.language',
                        'singleDetail.condition',
                    ]);
                }])
                ->orderBy('id')
                ->get();

        $count = $items->count();

        return Inertia::render('account/wishlist', [
            'title' => 'Wishlist',
            'description' => 'Products you have saved for later.',
            'items' => $items->map(fn (WishlistItem $item): array => $this->presentItem($item))->values()->all(),
            'wishlist_count' => $count,
            'wishlistCount' => $count,
            'meta' => [
                'title' => 'Wishlist',
                'description' => 'Products you have saved for later.',
                'noindex' => true,
            ],
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->status === ProductStatus::Active, 404);

        $user = $request->user();
        abort_if($user === null, 401);

        $this->wishlists->add($user, $product);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Added to wishlist.']);

        return back();
    }

    public function destroy(Request $request, string $product): RedirectResponse
    {
        $model = Product::withTrashed()->where('ulid', $product)->firstOrFail();

        $user = $request->user();
        abort_if($user === null, 401);

        $this->wishlists->remove($user, $model);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Removed from wishlist.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function presentItem(WishlistItem $item): array
    {
        $product = $item->product;
        $canAddToCart = $product !== null && $product->isPurchasable();
        $unavailable = ! $canAddToCart;
        $availability = $canAddToCart
            ? 'available'
            : ($product !== null && ! $product->trashed() && $product->status->value === 'active'
                ? 'out_of_stock'
                : 'unavailable');

        $image = $product?->images->first(fn ($image): bool => (bool) $image->is_primary)
            ?? $product?->images->first();
        $detail = $product?->singleDetail;
        $printing = $detail?->cardPrinting;

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'ulid' => $product?->ulid,
            'name' => $product === null ? 'Unavailable product' : $product->name,
            'url' => $product === null ? null : '/products/'.$product->ulid,
            'image_path' => $image === null ? $printing?->card?->image_path : $image->path,
            'type' => $product?->type->value,
            'badges' => array_values(array_filter([
                $product?->type->value,
                $detail?->condition?->name,
                $printing?->rarity?->name,
                $printing?->language?->name,
            ], fn (?string $value): bool => filled($value))),
            'price_cents' => $product?->price_cents,
            'price_formatted' => $product === null ? null : Money::format($product->price_cents),
            'stock_quantity' => $product === null ? 0 : $product->stock_quantity,
            'availability' => $availability,
            'available' => ! $unavailable,
            'unavailable' => $unavailable,
            'can_add_to_cart' => $canAddToCart,
        ];
    }
}
