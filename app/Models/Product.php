<?php

namespace App\Models;

use App\Concerns\HasUlid;
use App\Concerns\HasUniqueSlug;
use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Services\Content\StoreSettingService;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $ulid
 * @property int|null $category_id
 * @property int|null $owner_id
 * @property ProductType $type
 * @property string $name
 * @property string $search_name
 * @property string $slug
 * @property string $sku
 * @property string|null $short_description
 * @property string|null $description
 * @property int $price_cents
 * @property int|null $original_price_cents
 * @property int $stock_quantity
 * @property int|null $low_stock_threshold
 * @property ProductStatus $status
 * @property bool $is_featured
 * @property numeric-string|null $weight_grams
 * @property string|null $published_at
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property-read ProductCategory|null $category
 * @property-read ProductSingleDetail|null $singleDetail
 */
#[Fillable([
    'category_id', 'owner_id', 'type', 'name', 'search_name', 'slug', 'sku', 'short_description',
    'description', 'price_cents', 'original_price_cents',
    'low_stock_threshold', 'status', 'is_featured', 'weight_grams', 'published_at',
    'meta_title', 'meta_description', 'release_date',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasUlid, HasUniqueSlug, SoftDeletes;

    protected static function booting(): void
    {
        static::saving(function (Product $product): void {
            $product->search_name = Str::lower($product->name);
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        return static::generateUniqueSlug($name, $ignoreId);
    }

    /**
     * Only active products whose linked card is not pending purchase are visible publicly.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [ProductStatus::Active->value, ProductStatus::PreRelease->value])
            ->whereDoesntHave(
                'singleDetail.cardPrinting.card',
                fn (Builder $cardQuery) => $cardQuery->where('status', '!=', Card::STATUS_ACTIVE),
            );
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeOfType(Builder $query, ProductType|string $type): Builder
    {
        return $query->where('type', $type instanceof ProductType ? $type->value : $type);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_quantity', '>', 0);
    }

    public function availability(): ProductAvailability
    {
        $threshold = $this->low_stock_threshold ?? (int) app(StoreSettingService::class)->get('inventory.low_stock_threshold', 3);

        if ($this->stock_quantity <= 0) {
            return ProductAvailability::OutOfStock;
        }

        if ($this->stock_quantity <= $threshold) {
            return ProductAvailability::LowStock;
        }

        return ProductAvailability::InStock;
    }

    public function isPurchasable(): bool
    {
        if ($this->trashed() || ! $this->status->isPurchasable() || $this->stock_quantity <= 0) {
            return false;
        }

        $card = $this->card();

        return $card === null || $card->isVisiblePublicly();
    }

    public function card(): ?Card
    {
        $detail = $this->singleDetail;

        if ($detail === null) {
            return null;
        }

        $printing = $detail->cardPrinting;

        return $printing->card;
    }

    public function isPreRelease(): bool
    {
        return $this->status === ProductStatus::PreRelease;
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->where('owner_id', $user->id);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<ProductSingleDetail, $this>
     */
    public function singleDetail(): HasOne
    {
        return $this->hasOne(ProductSingleDetail::class);
    }

    /** @return HasOne<ProductImage, $this> */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasOne<Deck, $this> */
    public function deck(): HasOne
    {
        return $this->hasOne(Deck::class, 'product_id');
    }

    /** @return HasOne<ProductSetDetail, $this> */
    public function setDetail(): HasOne
    {
        return $this->hasOne(ProductSetDetail::class, 'product_id');
    }

    /** @return HasOne<SealedProductDetail, $this> */
    public function sealedDetail(): HasOne
    {
        return $this->hasOne(SealedProductDetail::class, 'product_id');
    }

    /** @return HasOne<LotDetail, $this> */
    public function lotDetail(): HasOne
    {
        return $this->hasOne(LotDetail::class, 'product_id');
    }

    /** @return HasMany<LotItem, $this> */
    public function lotItems(): HasMany
    {
        return $this->hasMany(LotItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasOne<AccessoryDetail, $this> */
    public function accessoryDetail(): HasOne
    {
        return $this->hasOne(AccessoryDetail::class, 'product_id');
    }

    /**
     * @return HasMany<InventoryMovement, $this>
     */
    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $search) use ($term): void {
            $search->where('search_name', 'like', '%'.$term.'%')
                ->orWhere('sku', 'like', '%'.$term.'%');
        });
    }

    public function resolveDetail(): ?Model
    {
        return match ($this->type) {
            ProductType::Single => $this->singleDetail,
            ProductType::Deck => $this->deck,
            ProductType::Set => $this->setDetail,
            ProductType::Sealed => $this->sealedDetail,
            ProductType::Lot => $this->lotDetail,
            ProductType::Accessory => $this->accessoryDetail,
        };
    }

    public function loadPresentationData(): static
    {
        $this->loadMissing([
            'category', 'images', 'primaryImage', 'singleDetail.cardPrinting.card.archetype', 'singleDetail.cardPrinting.card.artworks',
            'singleDetail.cardPrinting.set', 'singleDetail.cardPrinting.rarity',
            'singleDetail.cardPrinting.language', 'singleDetail.condition', 'deck.deckCards.card',
            'setDetail.cardSet', 'sealedDetail.cardSet', 'sealedDetail.language',
            'lotDetail.condition', 'lotDetail.language', 'lotItems.card', 'accessoryDetail',
        ]);

        return $this;
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'status' => ProductStatus::class,
            'price_cents' => 'integer',
            'original_price_cents' => 'integer',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_featured' => 'boolean',
            'weight_grams' => 'decimal:2',
            'published_at' => 'datetime',
            'release_date' => 'date',
        ];
    }
}
