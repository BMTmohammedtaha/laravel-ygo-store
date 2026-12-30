<?php

namespace App\Models;

use App\Concerns\HasUlid;
use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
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
 * @property int|null $weight_grams
 * @property string|null $published_at
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property-read ProductCategory|null $category
 * @property-read ProductSingleDetail|null $singleDetail
 */
#[Fillable([
    'category_id', 'type', 'name', 'search_name', 'slug', 'sku', 'short_description',
    'description', 'price_cents', 'original_price_cents', 'stock_quantity',
    'low_stock_threshold', 'status', 'is_featured', 'weight_grams', 'published_at',
    'meta_title', 'meta_description',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasUlid, SoftDeletes;

    protected static function booting(): void
    {
        static::saving(function (Product $product): void {
            $product->search_name = Str::lower($product->name);

            if (empty($product->slug)) {
                $product->slug = static::uniqueSlug($product->name, $product->id);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 1;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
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
            ->where('status', ProductStatus::Active)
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
        $threshold = $this->low_stock_threshold ?? 3;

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
        if ($this->trashed() || $this->status !== ProductStatus::Active || $this->stock_quantity <= 0) {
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

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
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
            'weight_grams' => 'integer',
            'published_at' => 'datetime',
        ];
    }
}
