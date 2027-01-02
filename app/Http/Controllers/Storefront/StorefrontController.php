<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\CardAttribute;
use App\Enums\CardEdition;
use App\Enums\CardType;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\SealedType;
use App\Http\Controllers\Controller;
use App\Models\Archetype;
use App\Models\Banner;
use App\Models\Card;
use App\Models\CardArtwork;
use App\Models\CardCondition;
use App\Models\CardRarity;
use App\Models\CardSet;
use App\Models\Deck;
use App\Models\HomepageSection;
use App\Models\Language;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\Content\StorefrontCache;
use App\Services\Wishlist\WishlistManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontController extends Controller
{
    public function home(StorefrontCache $cache): Response
    {
        $payload = $cache->homepage(function (): array {
            $banners = Banner::query()->where('is_active', true)->whereIn('placement', ['home_hero', 'home_promo'])->where(function (Builder $query): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })->where(function (Builder $query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })->orderBy('sort_order')->get();
            $sections = HomepageSection::query()->where('is_active', true)->orderBy('sort_order')->get()
                ->map(fn (HomepageSection $section): array => [
                    'id' => $section->id,
                    'type' => $section->type->value,
                    'title' => $section->title,
                    'subtitle' => $section->subtitle,
                    'items' => $this->resolveHomeSection($section),
                ])->filter(fn (array $section): bool => $section['type'] === 'category_nav' || $section['items'] !== [])->values();

            if ($sections->isEmpty()) {
                $sections = collect([
                    ['id' => 'featured', 'type' => 'featured_products', 'title' => 'Featured products', 'subtitle' => null, 'items' => $this->productRows(Product::query()->visible()->with($this->productRelations())->where('is_featured', true)->orderByDesc('stock_quantity')->limit(8)->get())],
                    ['id' => 'new', 'type' => 'new_arrivals', 'title' => 'New arrivals', 'subtitle' => null, 'items' => $this->productRows(Product::query()->visible()->with($this->productRelations())->latest()->limit(8)->get())],
                    ['id' => 'categories', 'type' => 'category_nav', 'title' => 'Shop by category', 'subtitle' => null, 'items' => $this->categories()],
                ]);
            }

            return [
                'banners' => $banners->map(fn (Banner $banner): array => ['title' => $banner->title, 'subtitle' => $banner->subtitle, 'image_path' => $banner->image_path, 'link_url' => $banner->link_url, 'link_label' => $banner->link_label])->values()->all(),
                'sections' => $sections->values()->all(),
            ];
        });

        return Inertia::render('storefront/home', [
            'banners' => $payload['banners'],
            'sections' => $payload['sections'],
            'meta' => ['title' => config('app.name'), 'description' => 'Find cards, decks, sealed products, and accessories for your next duel.'],
        ]);
    }

    public function catalog(Request $request, ?string $catalog = null): Response
    {
        $catalog ??= 'products';
        $type = match ($catalog) {
            'singles' => ProductType::Single,
            'decks' => ProductType::Deck,
            'sets' => ProductType::Set,
            'sealed' => ProductType::Sealed,
            'lots' => ProductType::Lot,
            'accessories', 'playmats', 'sleeves' => ProductType::Accessory,
            default => null,
        };
        $query = Product::query()->visible()->with($this->productRelations());
        if ($type !== null) {
            $query->where('type', $type);
        }
        if ($catalog === 'playmats') {
            $query->whereHas('accessoryDetail', fn (Builder $builder) => $builder->where('accessory_type', 'playmat'));
        } elseif ($catalog === 'sleeves') {
            $query->whereHas('accessoryDetail', fn (Builder $builder) => $builder->where('accessory_type', 'sleeves'));
        }

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'integer'],
            'min_price' => ['nullable', 'numeric', 'min:0'], 'max_price' => ['nullable', 'numeric', 'min:0'],
            'availability' => ['nullable', 'in:all,in_stock,out_of_stock'], 'condition' => ['nullable', 'integer'],
            'rarity' => ['nullable', 'integer'], 'language' => ['nullable', 'integer'], 'edition' => ['nullable', 'string', 'max:30'],
            'card_type' => ['nullable', 'string', 'max:40'], 'attribute' => ['nullable', 'string', 'max:20'],
            'monster_type' => ['nullable', 'string', 'max:50'], 'level_min' => ['nullable', 'integer', 'min:0'],
            'level_max' => ['nullable', 'integer', 'min:0'], 'archetype' => ['nullable', 'integer'],
            'card_set' => ['nullable', 'integer'], 'sealed_type' => ['nullable', 'string', 'max:30'],
            'accessory_type' => ['nullable', 'string', 'max:30'], 'deck_format' => ['nullable', 'string', 'max:50'],
            'featured' => ['nullable', 'boolean'], 'sort' => ['nullable', 'in:newest,price_asc,price_desc,name_asc,name_desc,featured,stock'],
        ]);
        $this->applyFilters($query, $filters);
        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'price_asc' => $query->orderBy('price_cents'),
            'price_desc' => $query->orderByDesc('price_cents'),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'featured' => $query->orderByDesc('is_featured')->latest(),
            'stock' => $query->orderByDesc('stock_quantity')->latest(),
            default => $query->latest(),
        };
        $title = match ($catalog) {
            'advanced-search' => 'Advanced search',
            'singles' => 'Singles', 'decks' => 'Decks', 'sets' => 'Product Sets', 'sealed' => 'Sealed Products',
            'lots' => 'Lots', 'playmats' => 'Playmats', 'sleeves' => 'Sleeves', 'accessories' => 'Accessories',
            default => 'Shop all products',
        };

        return Inertia::render('storefront/products/index', [
            'title' => $title,
            'catalog' => $catalog,
            'products' => $query->paginate(24)->withQueryString()->through(fn (Product $product): array => $this->presentProduct($product)),
            'filters' => $request->query(),
            'facets' => $this->facets(),
            'meta' => ['title' => $title, 'description' => 'Browse '.$title.' from '.config('app.name').'.'],
        ]);
    }

    public function product(Request $request, Product $product): Response
    {
        $product->load($this->productRelations());
        abort_unless($product->isPurchasable() || ($product->status->value === 'active' && $product->stock_quantity === 0), 404);
        abort_if(($product->card()?->isVisiblePublicly() ?? true) === false, 404);

        $productData = $this->presentProduct($product, true);
        $related = Product::query()->visible()->whereKeyNot($product->getKey())
            ->where(fn (Builder $query) => $query->where('type', $product->type)->orWhere('category_id', $product->category_id))
            ->with($this->productRelations())->orderByDesc('stock_quantity')->limit(8)->get();
        $user = $request->user();

        return Inertia::render('storefront/products/show', [
            'product' => $productData,
            'detail' => $productData['detail'] ?? [],
            'related' => $this->productRows($related),
            'wishlisted' => $user instanceof User ? app(WishlistManager::class)->has($user, $product) : false,
            'meta' => ['title' => $product->name, 'description' => $product->meta_description ?: $product->short_description ?: $product->name],
        ]);
    }

    public function card(Request $request, Card $card): Response
    {
        abort_unless($card->isVisiblePublicly(), 404);
        $card->load(['archetype', 'artworks']);
        $listings = Product::query()->visible()->whereHas('singleDetail.cardPrinting', fn (Builder $query) => $query->where('card_id', $card->id))
            ->with($this->productRelations())->orderByRaw('CASE WHEN stock_quantity > 0 THEN 0 ELSE 1 END')->orderBy('price_cents')
            ->paginate(12, ['*'], 'listings_page')->withQueryString()->through(fn (Product $product): array => $this->presentProduct($product, true));
        $printings = $card->printings()->with(['set', 'rarity', 'language'])->orderBy('set_code')
            ->paginate(12, ['*'], 'printings_page')->withQueryString()->through(fn ($printing): array => ['set' => $printing->set?->name, 'set_code' => $printing->set_code, 'card_number' => $printing->card_number, 'rarity' => $printing->rarity?->name, 'language' => $printing->language?->name, 'edition' => $printing->edition->value, 'set_image' => $printing->set?->image_path]);

        return Inertia::render('storefront/cards/show', [
            'card' => ['id' => $card->id, 'name' => $card->name, 'slug' => $card->slug, 'card_type' => $card->card_type->value, 'monster_type' => $card->monster_type, 'attribute' => $card->attribute?->value, 'level' => $card->level, 'rank' => $card->rank, 'link_rating' => $card->link_rating, 'atk' => $card->atk, 'def' => $card->def, 'card_text' => $card->card_text, 'description' => $card->description, 'image_path' => $card->image_path, 'artworks' => $this->cardArtworkPayload($card, $card->name), 'archetype' => $card->archetype?->name],
            'printings' => $printings,
            'listings' => $listings,
            'meta' => ['title' => $card->name, 'description' => $card->description ?: $card->card_text ?: $card->name],
        ]);
    }

    public function cardSets(Request $request): Response
    {
        $availableOnly = $request->boolean('available');
        $sets = CardSet::query()->where('is_active', true)
            ->when($availableOnly, fn (Builder $query) => $query->whereHas('printings.singleDetails.product', fn (Builder $products) => $products->visible()))
            ->withCount('cards')->orderByDesc('release_date')->paginate(24)->withQueryString();

        return Inertia::render('storefront/card-sets/index', ['sets' => $sets, 'availableOnly' => $availableOnly, 'meta' => ['title' => 'Card Sets', 'description' => 'Browse Yu-Gi-Oh! card sets and releases.']]);
    }

    public function cards(Request $request): Response
    {
        $cards = Card::query()->visible()->with('archetype')->when($request->string('q')->isNotEmpty(), fn (Builder $query) => $query->where('search_name', 'like', '%'.mb_strtolower($request->string('q')->toString()).'%'))
            ->latest()->paginate(24)->withQueryString()->through(fn (Card $card): array => ['id' => $card->id, 'name' => $card->name, 'slug' => $card->slug, 'card_type' => $card->card_type->value, 'attribute' => $card->attribute?->value, 'level' => $card->level, 'image_path' => $card->image_path, 'archetype' => $card->archetype?->name]);

        return Inertia::render('storefront/cards/index', ['cards' => $cards, 'filters' => $request->query(), 'meta' => ['title' => 'Cards', 'description' => 'Browse cards and available listings.']]);
    }

    public function search(Request $request): Response
    {
        $term = mb_substr(trim($request->string('q')->toString()), 0, 100);
        $like = '%'.mb_strtolower($term).'%';
        $sets = CardSet::query()->where('is_active', true)->when($term === '', fn (Builder $query) => $query->whereRaw('1 = 0'))->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%')))->paginate(12, ['*'], 'sets_page')->withQueryString()->through(fn (CardSet $set): array => ['id' => $set->id, 'name' => $set->name, 'code' => $set->code, 'slug' => $set->slug]);
        $cards = Card::query()->visible()->when($term === '', fn (Builder $query) => $query->whereRaw('1 = 0'))->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('search_name', 'like', $like)->orWhereHas('archetype', fn (Builder $archetype) => $archetype->where('name', 'like', $like))->orWhereHas('printings', fn (Builder $printing) => $printing->where('set_code', 'like', '%'.$term.'%')->orWhere('card_number', 'like', '%'.$term.'%')->orWhereHas('set', fn (Builder $set) => $set->where('name', 'like', $like)))))->with('archetype')->paginate(12, ['*'], 'cards_page')->withQueryString()->through(fn (Card $card): array => ['name' => $card->name, 'slug' => $card->slug, 'image_path' => $card->image_path]);
        $products = Product::query()->visible()->with($this->productRelations())->when($term === '', fn (Builder $query) => $query->whereRaw('1 = 0'))->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('search_name', 'like', $like)->orWhere('sku', 'like', '%'.$term.'%')->orWhereHas('singleDetail.cardPrinting', fn (Builder $printing) => $printing->where('set_code', 'like', '%'.$term.'%')->orWhere('card_number', 'like', '%'.$term.'%')->orWhereHas('set', fn (Builder $set) => $set->where('name', 'like', $like)))))->latest()->paginate(12, ['*'], 'products_page')->withQueryString()->through(fn (Product $product): array => $this->presentProduct($product));

        return Inertia::render('storefront/search', ['term' => $term, 'products' => $products, 'cards' => $cards, 'sets' => $sets, 'meta' => ['title' => 'Search', 'description' => 'Search cards, products, and sets.'], 'noindex' => true]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $term = trim($request->string('q')->toString());
        abort_if(mb_strlen($term) > 100, 422);
        if (mb_strlen($term) < 2) {
            return response()->json(['suggestions' => []]);
        }

        $like = '%'.mb_strtolower($term).'%';
        $suggestions = Card::query()->visible()->where('search_name', 'like', $like)->limit(3)->get()->map(fn (Card $card): array => ['type' => 'card', 'name' => $card->name, 'subtitle' => $card->card_type->value, 'url' => '/cards/'.$card->slug])
            ->concat(Product::query()->visible()->where(fn (Builder $query) => $query->where('search_name', 'like', $like)->orWhere('sku', 'like', '%'.$term.'%'))->limit(3)->get()->map(fn (Product $product): array => ['type' => 'product', 'name' => $product->name, 'subtitle' => $product->type->value, 'url' => '/products/'.$product->ulid]))
            ->concat(CardSet::query()->where('is_active', true)->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('code', 'like', '%'.$term.'%'))->limit(3)->get()->map(fn (CardSet $set): array => ['type' => 'set', 'name' => $set->name, 'subtitle' => $set->code, 'url' => '/advanced-search?card_set='.$set->id]))
            ->take(8)->values();

        return response()->json(['suggestions' => $suggestions]);
    }

    public function advancedSearch(Request $request): Response
    {
        return $this->catalog($request, 'advanced-search');
    }

    /** @return array<string, mixed> */
    private function facets(): array
    {
        return [
            'categories' => ProductCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'parent_id']),
            'conditions' => CardCondition::query()->orderBy('sort_order')->get(['id', 'name']),
            'rarities' => CardRarity::query()->orderBy('sort_order')->get(['id', 'name']),
            'languages' => Language::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'sets' => CardSet::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'archetypes' => Archetype::query()->orderBy('name')->get(['id', 'name']),
            'types' => ProductType::options(),
            'card_types' => CardType::options(),
            'attributes' => CardAttribute::options(),
            'editions' => CardEdition::options(),
            'sealed_types' => SealedType::options(),
            'accessory_types' => ['playmat' => 'Playmats', 'sleeves' => 'Sleeves', 'deck_box' => 'Deck boxes', 'binder' => 'Binders', 'dice' => 'Dice'],
            'monster_types' => Card::query()->whereNotNull('monster_type')->distinct()->orderBy('monster_type')->pluck('monster_type', 'monster_type'),
            'deck_formats' => Deck::query()->whereNotNull('format')->distinct()->orderBy('format')->pluck('format', 'format'),
        ];
    }

    /** @return list<string> */
    private function productRelations(): array
    {
        return ['category', 'images', 'singleDetail.cardPrinting.card.archetype', 'singleDetail.cardPrinting.card.artworks', 'singleDetail.cardPrinting.set', 'singleDetail.cardPrinting.rarity', 'singleDetail.cardPrinting.language', 'singleDetail.condition', 'deck.deckCards.card', 'deck.deckCards.cardPrinting', 'setDetail.cardSet', 'sealedDetail.cardSet', 'sealedDetail.language', 'lotDetail.condition', 'lotDetail.language', 'lotItems.card', 'accessoryDetail'];
    }

    /**
     * @param  Builder<Product>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (filled($filters['q'] ?? null)) {
            $term = mb_strtolower((string) $filters['q']);
            $query->where(fn (Builder $builder) => $builder->where('search_name', 'like', '%'.$term.'%')->orWhere('sku', 'like', '%'.$term.'%')
                ->orWhereHas('singleDetail.cardPrinting.card', fn (Builder $card) => $card->where('search_name', 'like', '%'.$term.'%'))
                ->orWhereHas('singleDetail.cardPrinting', fn (Builder $printing) => $printing->where('set_code', 'like', '%'.$term.'%')->orWhere('card_number', 'like', '%'.$term.'%')));
        }
        if (filled($filters['category'] ?? null)) {
            $ids = [(int) $filters['category']];
            $frontier = $ids;
            while ($frontier !== []) {
                $children = ProductCategory::query()->whereIn('parent_id', $frontier)->pluck('id')->map(fn ($id): int => (int) $id)->all();
                $children = array_values(array_diff($children, $ids));
                $ids = [...$ids, ...$children];
                $frontier = $children;
            }
            $query->whereIn('category_id', $ids);
        }
        if (isset($filters['min_price'])) {
            $query->where('price_cents', '>=', (int) round((float) $filters['min_price'] * 100));
        }
        if (isset($filters['max_price'])) {
            $query->where('price_cents', '<=', (int) round((float) $filters['max_price'] * 100));
        }
        if (($filters['availability'] ?? '') === 'in_stock') {
            $query->where('stock_quantity', '>', 0);
        }
        if (($filters['availability'] ?? '') === 'out_of_stock') {
            $query->where('stock_quantity', '<=', 0);
        }
        if (! empty($filters['featured'])) {
            $query->where('is_featured', true);
        }
        if (filled($filters['condition'] ?? null)) {
            $query->whereHas('singleDetail', fn (Builder $builder) => $builder->where('condition_id', $filters['condition']));
        }
        if (filled($filters['rarity'] ?? null)) {
            $query->whereHas('singleDetail.cardPrinting', fn (Builder $builder) => $builder->where('rarity_id', $filters['rarity']));
        }
        if (filled($filters['language'] ?? null)) {
            $query->whereHas('singleDetail.cardPrinting', fn (Builder $builder) => $builder->where('language_id', $filters['language']));
        }
        foreach (['card_type' => 'card_type', 'attribute' => 'attribute', 'monster_type' => 'monster_type', 'archetype' => 'archetype_id'] as $key => $column) {
            if (filled($filters[$key] ?? null)) {
                $query->whereHas('singleDetail.cardPrinting.card', fn (Builder $builder) => $builder->where($column, $filters[$key]));
            }
        }
        if (filled($filters['card_set'] ?? null)) {
            $query->where(fn (Builder $builder) => $builder
                ->whereHas('singleDetail.cardPrinting', fn (Builder $printing) => $printing->where('card_set_id', $filters['card_set']))
                ->orWhereHas('setDetail', fn (Builder $set) => $set->where('card_set_id', $filters['card_set']))
                ->orWhereHas('sealedDetail', fn (Builder $sealed) => $sealed->where('card_set_id', $filters['card_set'])));
        }
        if (filled($filters['sealed_type'] ?? null)) {
            $query->whereHas('sealedDetail', fn (Builder $builder) => $builder->where('sealed_type', $filters['sealed_type']));
        }
        if (filled($filters['accessory_type'] ?? null)) {
            $query->whereHas('accessoryDetail', fn (Builder $builder) => $builder->where('accessory_type', $filters['accessory_type']));
        }
        if (filled($filters['deck_format'] ?? null)) {
            $query->whereHas('deck', fn (Builder $builder) => $builder->where('format', $filters['deck_format']));
        }
        foreach (['level_min' => '>=', 'level_max' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $query->whereHas('singleDetail.cardPrinting.card', fn (Builder $builder) => $builder->where('level', $operator, $filters[$key]));
            }
        }
        if (filled($filters['edition'] ?? null)) {
            $query->whereHas('singleDetail.cardPrinting', fn (Builder $builder) => $builder->where('edition', $filters['edition']));
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function resolveHomeSection(HomepageSection $section): array
    {
        $config = $section->getAttribute('config');
        $config = is_array($config) ? $config : [];
        $limit = min(max((int) ($config['limit'] ?? 8), 1), 24);

        return match ($section->type->value) {
            'featured_products' => $this->productRows(Product::query()->visible()->with($this->productRelations())->where('is_featured', true)->orderByDesc('stock_quantity')->limit($limit)->get()),
            'new_arrivals' => $this->productRows(Product::query()->visible()->with($this->productRelations())->latest()->limit($limit)->get()),
            'sealed_promotions' => $this->productRows(Product::query()->visible()->with($this->productRelations())->where('type', ProductType::Sealed)->orderByDesc('is_featured')->latest()->limit($limit)->get()),
            'accessories' => $this->productRows(Product::query()->visible()->with($this->productRelations())->where('type', ProductType::Accessory)->latest()->limit($limit)->get()),
            'custom_products' => $this->customProducts(is_array($config['product_ids'] ?? null) ? $config['product_ids'] : [], $limit),
            'popular_cards' => Card::query()->visible()->withCount(['printings as listings_count' => fn ($query) => $query->whereHas('singleDetail.product', fn ($products) => $products->whereIn('status', [ProductStatus::Active->value, ProductStatus::PreRelease->value])->where('stock_quantity', '>', 0))])->orderByDesc('listings_count')->limit($limit)->get()->map(fn (Card $card): array => ['id' => $card->id, 'name' => $card->name, 'url' => '/cards/'.$card->slug, 'image_path' => $card->image_path, 'count' => $card->listings_count])->values()->all(),
            'featured_sets' => CardSet::query()->where('is_active', true)->withCount('cards')->orderByDesc('release_date')->limit($limit)->get()->map(fn (CardSet $set): array => ['id' => $set->id, 'name' => $set->name, 'code' => $set->code, 'image_path' => $set->image_path, 'count' => $set->cards_count, 'url' => '/advanced-search?card_set='.$set->id])->values()->all(),
            'category_nav' => $this->categories(),
            'best_sellers' => $this->bestSellers($limit),
        };
    }

    /** @return array<int, array<string, mixed>> */
    private function bestSellers(int $limit): array
    {
        $productIds = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotNull('order_items.product_id')
            ->whereNotIn('orders.status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
            ->whereHas('product', fn (Builder $query) => $query->whereIn('status', [ProductStatus::Active->value, ProductStatus::PreRelease->value]))
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as sold_qty')
            ->groupBy('order_items.product_id')
            ->orderByDesc('sold_qty')
            ->limit($limit)
            ->pluck('product_id');

        if ($productIds->isEmpty()) {
            return [];
        }

        $products = Product::query()
            ->visible()
            ->with($this->productRelations())
            ->whereIn('id', $productIds->all())
            ->get()
            ->keyBy('id');

        $ordered = $productIds
            ->map(fn ($id) => $products->get((int) $id))
            ->filter()
            ->values();

        return $this->productRows($ordered);
    }

    /** @return array<int, array<string, mixed>> */
    private function categories(): array
    {
        return ProductCategory::query()->where('is_active', true)->whereNull('parent_id')->withCount(['products' => fn ($query) => $query->whereIn('status', [ProductStatus::Active->value, ProductStatus::PreRelease->value])])->orderBy('sort_order')->limit(12)->get()->map(fn (ProductCategory $category): array => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug, 'count' => $category->products_count, 'url' => '/products?category='.$category->id, 'image_path' => $category->image_path])->values()->all();
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, array<string, mixed>>
     */
    private function customProducts(array $ids, int $limit): array
    {
        $orderedIds = array_values(array_filter(array_map('intval', $ids), fn (int $id): bool => $id > 0));
        if ($orderedIds === []) {
            return [];
        }
        $products = Product::query()->visible()->with($this->productRelations())->whereIn('id', $orderedIds)->get()
            ->sortBy(fn (Product $product): int|false => array_search($product->id, $orderedIds, true))
            ->take($limit);

        return $this->productRows($products);
    }

    /**
     * @param  iterable<Product>  $products
     * @return array<int, array<string, mixed>>
     */
    private function productRows(iterable $products, bool $listing = false): array
    {
        $rows = [];
        foreach ($products as $product) {
            $rows[] = $this->presentProduct($product, $listing);
        }

        return $rows;
    }

    /**
     * @return list<array{key: string, path: string, thumb_path: string|null, alt: string, is_primary: bool}>
     */
    private function cardArtworkPayload(Card $card, string $alt): array
    {
        $artworks = $card->relationLoaded('artworks')
            ? $card->artworks->sortBy(fn (CardArtwork $artwork): array => [$artwork->is_primary ? 0 : 1, $artwork->sort_order, $artwork->id])->values()
            : $card->artworks()->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')->get();

        if ($artworks->isEmpty()) {
            if ($card->image_path === null) {
                return [];
            }

            return [[
                'key' => 'legacy-card-'.$card->id,
                'path' => $card->image_path,
                'thumb_path' => $card->image_thumb_path,
                'alt' => $alt,
                'is_primary' => true,
            ]];
        }

        $primary = $artworks->firstWhere('is_primary', true) ?? $artworks->first();
        $items = [];
        foreach ($artworks as $artwork) {
            $items[] = [
                'key' => 'artwork-'.$artwork->id,
                'path' => $artwork->path,
                'thumb_path' => $artwork->thumb_path,
                'alt' => $alt,
                'is_primary' => $artwork->id === $primary->id,
            ];
        }

        return $items;
    }

    /**
     * @return list<array{key: string, path: string, thumb_path: string|null, alt: string, is_primary: bool}>
     */
    private function productArtworks(Product $product, ?Card $card): array
    {
        $sortedImages = $product->images
            ->sortBy(fn ($image): array => [$image->is_primary ? 0 : 1, $image->sort_order, $image->id])
            ->values();
        $artworks = [];
        $seenPaths = [];
        $primaryAssigned = false;

        foreach ($sortedImages as $image) {
            $seenPaths[$image->path] = true;
            $isPrimary = ! $primaryAssigned && ($image->is_primary || $artworks === []);
            if ($isPrimary) {
                $primaryAssigned = true;
            }
            $artworks[] = [
                'key' => 'image-'.$image->id,
                'path' => $image->path,
                'thumb_path' => $image->thumb_path,
                'alt' => $image->alt ?: $product->name,
                'is_primary' => $isPrimary,
            ];
        }

        if ($card !== null) {
            foreach ($this->cardArtworkPayload($card, $product->name) as $artwork) {
                if (isset($seenPaths[$artwork['path']])) {
                    continue;
                }
                $seenPaths[$artwork['path']] = true;
                $isPrimary = ! $primaryAssigned && $artwork['is_primary'];
                if ($isPrimary) {
                    $primaryAssigned = true;
                }
                $artworks[] = [
                    'key' => $artwork['key'],
                    'path' => $artwork['path'],
                    'thumb_path' => $artwork['thumb_path'],
                    'alt' => $artwork['alt'],
                    'is_primary' => $isPrimary,
                ];
            }
        }

        if (! $primaryAssigned && $artworks !== []) {
            $artworks[0]['is_primary'] = true;
        }

        return $artworks;
    }

    /** @return array<string, mixed> */
    private function presentProduct(Product $product, bool $full = false): array
    {
        $detail = $product->singleDetail;
        $printing = $detail?->cardPrinting;
        $card = $printing?->card;
        $image = $product->images->first(fn ($item) => $item->is_primary) ?? $product->images->first();
        $imagePath = $image === null ? $card?->image_path : $image->path;
        $imageAlt = $image === null ? $product->name : ($image->alt ?: $product->name);
        $result = ['id' => $product->id, 'ulid' => $product->ulid, 'name' => $product->name, 'slug' => $product->slug, 'type' => $product->type->value, 'price_cents' => $product->price_cents, 'original_price_cents' => $product->original_price_cents, 'stock_quantity' => $product->stock_quantity, 'availability' => $product->availability()->value, 'is_purchasable' => $product->isPurchasable(), 'image_path' => $imagePath, 'image_alt' => $imageAlt, 'url' => '/products/'.$product->ulid, 'card' => $card === null ? null : ['name' => $card->name, 'slug' => $card->slug], 'category' => $product->category?->name, 'rarity' => $printing?->rarity?->name, 'condition' => $detail?->condition?->name, 'set_name' => $printing?->set?->name, 'set_code' => $printing?->set_code, 'card_number' => $printing?->card_number, 'language' => $printing?->language?->name, 'edition' => $printing?->edition?->value];
        if (! $full) {
            return $result;
        }
        $result['description'] = $product->description;
        $result['short_description'] = $product->short_description;
        $result['images'] = $product->images->map(fn ($item): array => ['path' => $item->path, 'thumb_path' => $item->thumb_path, 'alt' => $item->alt ?? $product->name, 'is_primary' => $item->is_primary])->all();
        $result['artworks'] = $this->productArtworks($product, $card);
        $result['detail'] = match ($product->type) {
            ProductType::Single => ['card' => $card?->only(['name', 'slug', 'card_type', 'monster_type', 'attribute', 'level', 'rank', 'link_rating', 'atk', 'def', 'card_text', 'description', 'image_path']), 'set' => $printing?->set?->only(['name', 'code', 'release_date', 'total_cards', 'image_path']), 'set_code' => $printing?->set_code, 'card_number' => $printing?->card_number, 'rarity' => $printing?->rarity?->name, 'language' => $printing?->language?->name, 'edition' => $printing?->edition?->value, 'condition' => $detail?->condition?->name],
            ProductType::Deck => ['description' => $product->deck?->description, 'format' => $product->deck?->format, 'cards' => $product->deck?->deckCards->map(fn ($row): array => ['zone' => $row->zone->value, 'quantity' => $row->quantity, 'card' => $row->card?->only(['name', 'slug', 'image_path']), 'printing' => $row->cardPrinting?->only(['set_code', 'card_number'])])->all() ?? []],
            ProductType::Set => $this->presentSetDetail($product),
            ProductType::Sealed => $this->presentSealedDetail($product),
            ProductType::Lot => ['detail' => $product->lotDetail?->loadMissing(['condition', 'language'])->toArray(), 'items' => $product->lotItems->map(fn ($item): array => ['quantity' => $item->quantity, 'description' => $item->description, 'card' => $item->card?->only(['name', 'slug', 'image_path'])])->all()],
            ProductType::Accessory => $product->accessoryDetail?->toArray() ?? [],
        };

        return $result;
    }

    /** @return array<string, mixed> */
    private function presentSetDetail(Product $product): array
    {
        $detail = $product->setDetail;
        $set = $detail?->cardSet;
        if ($detail === null) {
            return [];
        }
        $cards = $set?->cards()->visible()->distinct()->orderBy('name')->limit(60)->get() ?? collect();

        return [
            'includes_full_set' => $detail->includes_full_set,
            'notes' => $detail->notes,
            'card_set' => $set === null ? null : ['name' => $set->name, 'code' => $set->code, 'release_date' => $set->release_date === null ? null : substr((string) $set->release_date, 0, 10), 'total_cards' => $set->total_cards, 'image_path' => $set->image_path],
            'cards' => $cards->map(fn (Card $card): array => ['name' => $card->name, 'slug' => $card->slug, 'image_path' => $card->image_path])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function presentSealedDetail(Product $product): array
    {
        $detail = $product->sealedDetail;
        if ($detail === null) {
            return [];
        }
        $set = $detail->cardSet;

        return ['sealed_type' => $detail->sealed_type->value, 'edition' => $detail->edition->value, 'release_date' => $detail->release_date?->toDateString(), 'manufacturer' => $detail->manufacturer, 'language' => $detail->language?->name, 'card_set' => $set === null ? null : ['name' => $set->name, 'code' => $set->code, 'release_date' => $set->release_date?->toDateString(), 'total_cards' => $set->total_cards, 'image_path' => $set->image_path]];
    }
}
