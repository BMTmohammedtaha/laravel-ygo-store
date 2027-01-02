<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\ArchiveProduct;
use App\Actions\Products\CreateProduct;
use App\Actions\Products\RestoreProduct;
use App\Actions\Products\UpdateProduct;
use App\Enums\CardEdition;
use App\Enums\InventoryMovementType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Archetype;
use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\CardSet;
use App\Models\Language;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Cards\CardArtworkService;
use App\Services\Cards\YgoProDeckCatalogService;
use App\Services\Content\StoreSettingService;
use App\Services\Images\ImageProcessor;
use App\Services\Images\RemoteImageImporter;
use App\Services\Inventory\InventoryService;
use App\Services\Products\ProductExport;
use App\Services\Products\ProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $query = Product::query()->manageableBy($request->user())->with(['category', 'owner', 'primaryImage', 'singleDetail.cardPrinting.card'])->withCount('images');
        if ($request->boolean('archived')) {
            $query->onlyTrashed();
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('status') && ! in_array($request->input('status'), ['out_of_stock', 'low_stock'], true)) {
            $query->where('status', $request->string('status'));
        }
        if ($request->input('status') === 'out_of_stock') {
            $query->where('stock_quantity', 0);
        }
        if ($request->input('status') === 'low_stock') {
            $threshold = (int) app(StoreSettingService::class)->get('inventory.low_stock_threshold', 3);
            $query->where('stock_quantity', '>', 0)->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [$threshold]);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }
        if ($request->filled('search')) {
            $query->search((string) $request->input('search'));
        }
        $sort = in_array($request->input('sort'), ['name', 'sku', 'price_cents', 'stock_quantity', 'created_at'], true) ? $request->input('sort') : 'created_at';
        $products = $query->orderBy($sort, $sort === 'created_at' ? 'desc' : 'asc')->paginate(20)->withQueryString();

        return Inertia::render('admin/products/index', [
            'products' => $products->through(fn (Product $product): array => [
                'id' => $product->id, 'ulid' => $product->ulid, 'name' => $product->name, 'sku' => $product->sku,
                'type' => $product->type->value, 'status' => $product->status->value, 'price_cents' => $product->price_cents,
                'release_date' => $product->release_date?->toDateString(),
                'stock_quantity' => $product->stock_quantity, 'availability' => $product->availability()->value,
                'category' => $product->category?->name, 'images_count' => $product->images_count,
                'owner_id' => $product->owner_id, 'owner_name' => $product->owner?->name,
                'image_path' => $product->primaryImage?->thumb_path ?? $product->primaryImage?->path
                    ?? $product->singleDetail?->cardPrinting?->card->image_thumb_path
                    ?? $product->singleDetail?->cardPrinting?->card->image_path,
                'image_alt' => $product->primaryImage?->alt ?: $product->name,
                'deleted_at' => $product->deleted_at?->toIso8601String(),
            ]),
            'filters' => $request->only(['type', 'status', 'category_id', 'featured', 'search', 'sort', 'archived']),
            'types' => ProductType::options(),
            'categories' => ProductCategory::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): InertiaResponse
    {
        return Inertia::render('admin/products/form', ['mode' => 'create', 'product' => null] + $this->formOptions($request->user()));
    }

    public function generateSku(): JsonResponse
    {
        do {
            $sku = 'YGO-'.Str::upper(Str::random(10));
        } while (Product::withTrashed()->where('sku', $sku)->exists());

        return response()->json(['sku' => $sku]);
    }

    public function generateSlug(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        return response()->json(['slug' => Product::generateUniqueSlug($data['name'])]);
    }

    public function store(StoreProductRequest $request, CreateProduct $create, ProductImageService $images): RedirectResponse
    {
        $data = $this->ownershipData($request->productData(), $request->user());
        $token = (string) data_get($data, 'detail.ygoprodeck_token', '');
        $product = $create->handle($data, $request->user());
        if ($token !== '') {
            app(YgoProDeckCatalogService::class)->complete($token);
        }
        $files = array_values($request->file('images', []));
        if ($files !== []) {
            $images->storeMany($product, $files);
        } elseif (is_string($request->input('product_image_url')) && trim($request->input('product_image_url')) !== '') {
            $images->storeFromUrl($product, trim($request->input('product_image_url')));
        }
        $this->storeCardImage($product, $request, app(ImageProcessor::class));

        return to_route('admin.products.show', $product)->with('success', 'Product created.');
    }

    public function show(Request $request, Product $product): InertiaResponse
    {
        $this->authorizeProduct($request->user(), $product, 'products.view');
        $product->loadPresentationData()->load('inventoryMovements.user');

        return Inertia::render('admin/products/show', [
            'product' => $this->serializeProduct($product),
            'movements' => $product->inventoryMovements()->latest('id')->limit(20)->get()->map(fn ($movement): array => [
                'id' => $movement->id, 'type' => $movement->type->value, 'delta' => $movement->quantity_delta,
                'before' => $movement->quantity_before, 'after' => $movement->quantity_after, 'reason' => $movement->reason,
                'created_at' => $movement->created_at?->toIso8601String(), 'user' => $movement->user?->name,
            ]),
        ]);
    }

    public function edit(Request $request, Product $product): InertiaResponse
    {
        $this->authorizeProduct($request->user(), $product, 'products.manage');
        $product->loadPresentationData();

        return Inertia::render('admin/products/form', ['mode' => 'edit', 'product' => $this->serializeProduct($product)] + $this->formOptions($request->user()));
    }

    public function update(UpdateProductRequest $request, Product $product, UpdateProduct $update, ProductImageService $images): RedirectResponse
    {
        $this->authorizeProduct($request->user(), $product, 'products.manage');
        $updated = $update->handle($product, $this->ownershipData($request->productData(), $request->user()));
        $files = array_values($request->file('images', []));
        if ($files !== []) {
            $images->storeMany($updated, $files);
        } elseif (is_string($request->input('product_image_url')) && trim($request->input('product_image_url')) !== '') {
            $images->storeFromUrl($updated, trim($request->input('product_image_url')));
        }
        $this->storeCardImage($updated, $request, app(ImageProcessor::class));

        return to_route('admin.products.show', $updated)->with('success', 'Product updated.');
    }

    public function destroy(Request $request, Product $product, ArchiveProduct $archive): RedirectResponse
    {
        $this->authorizeProduct($request->user(), $product, 'products.manage');
        $archive->handle($product);

        return to_route('admin.products.index')->with('success', 'Product archived.');
    }

    public function restore(Request $request, string $product, RestoreProduct $restore): RedirectResponse
    {
        $record = Product::withTrashed()->manageableBy($request->user())->where('ulid', $product)->firstOrFail();
        $restore->handle($record);

        return to_route('admin.products.show', $record)->with('success', 'Product restored.');
    }

    private function storeCardImage(Product $product, Request $request, ImageProcessor $processor): void
    {
        if (! $request->user()->isAdmin()) {
            return;
        }
        $product->loadMissing('singleDetail.cardPrinting.card');
        $card = $product->singleDetail?->cardPrinting?->card;
        if ($card === null) {
            return;
        }

        $file = $request->file('card_image');
        $url = trim((string) $request->input('detail.card_image_url', ''));
        if ($file !== null) {
            $processed = $processor->storeUploadedImage($file, 'cards/manual/'.$card->id, ['max_bytes' => 5_000_000]);
            app(CardArtworkService::class)->recordManual($card, null, $processed->path, $processed->thumbPath);
        } elseif ($url !== '') {
            $processed = app(RemoteImageImporter::class)->store($url, 'cards/manual/'.$card->id, 'detail.card_image_url');
            app(CardArtworkService::class)->recordManual($card, $url, $processed->path, $processed->thumbPath);
        }
    }

    public function stock(Request $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $this->authorizeProduct($request->user(), $product, 'inventory.manage');
        $data = $request->validate(['delta' => ['required', 'integer', 'between:-1000000,1000000', 'not_in:0'], 'reason' => ['required', 'string', 'max:255']]);
        try {
            $inventory->adjust($product, (int) $data['delta'], InventoryMovementType::Adjustment, $data['reason'], null, $request->user());
        } catch (InsufficientStockException $exception) {
            throw ValidationException::withMessages(['delta' => $exception->getMessage()]);
        }
        app(ActivityLogger::class)->log('product.stock_adjusted', 'Stock adjusted', $product, ['delta' => (int) $data['delta'], 'reason' => $data['reason']]);

        return back()->with('success', 'Stock updated.');
    }

    public function bulk(Request $request, ArchiveProduct $archive, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer', 'distinct'],
            'action' => ['required', Rule::in(['activate', 'draft', 'archive', 'change_category', 'adjust_price', 'set_quantity', 'set_status'])],
            'category_id' => ['required_if:action,change_category', 'nullable', 'exists:product_categories,id'],
            'adjustment_type' => ['required_if:action,adjust_price', Rule::in(['fixed', 'percent'])],
            'adjustment_value' => ['required_if:action,adjust_price', 'numeric', 'min:0', 'max:1000000'],
            'direction' => ['required_if:action,adjust_price', Rule::in(['increase', 'decrease'])],
            'quantity' => ['required_if:action,set_quantity', 'integer', 'between:0,1000000'],
            'status' => ['required_if:action,set_status', Rule::in(array_values(array_diff(ProductStatus::values(), [ProductStatus::Archived->value])))],
        ]);
        $count = count($data['ids']);
        DB::transaction(function () use ($data, $archive, $inventory, $request, $count): void {
            $products = Product::query()->manageableBy($request->user())->whereIn('id', $data['ids'])->orderBy('id')->lockForUpdate()->get();
            if ($products->count() !== $count) {
                throw ValidationException::withMessages(['ids' => 'One or more selected products are archived or no longer available. Refresh the list and try again.']);
            }
            foreach ($products as $product) {
                match ((string) $data['action']) {
                    'activate' => $product->update(['status' => ProductStatus::Active]),
                    'draft' => $product->update(['status' => ProductStatus::Draft]),
                    'archive' => $archive->handle($product),
                    'change_category' => $product->update(['category_id' => $data['category_id']]),
                    'adjust_price' => $this->adjustPrice($product, $data),
                    'set_quantity' => $inventory->setStock($product, (int) $data['quantity'], InventoryMovementType::Adjustment, 'Bulk quantity update', null, $request->user()),
                    'set_status' => $product->update(['status' => ProductStatus::from((string) $data['status'])]),
                    default => null,
                };
            }
        });
        app(ActivityLogger::class)->log('product.bulk_updated', 'Bulk product update', null, ['action' => $data['action'], 'count' => $count]);

        return back()->with('success', $count.' products updated.');
    }

    public function export(Request $request, ProductExport $export): StreamedResponse
    {
        return $export->response($request->user());
    }

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $term = trim((string) ($validated['q'] ?? ''));

        $query = Product::query()->manageableBy($request->user())
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('name');

        if ($term !== '') {
            $lower = mb_strtolower($term);
            $query->where(function ($builder) use ($lower, $term): void {
                $builder->where('search_name', 'like', '%'.$lower.'%')
                    ->orWhere('sku', 'like', '%'.$term.'%');
            });
        }

        $products = $query
            ->limit(20)
            ->get(['id', 'ulid', 'name', 'sku', 'status'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'ulid' => $product->ulid,
                'name' => $product->name,
                'sku' => $product->sku,
                'status' => $product->status->value,
            ])
            ->values();

        return response()->json(['data' => $products]);
    }

    /** @return array<string, mixed> */
    private function formOptions(User $user): array
    {
        return [
            'types' => ProductType::options(),
            'statuses' => ProductStatus::options(),
            'categories' => ProductCategory::query()->orderBy('name')->get(['id', 'name']),
            'owners' => $user->isAdmin() ? User::query()->staff()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])->filter(fn (User $owner): bool => $owner->can('products.manage'))->values() : [],
            'is_platform_admin' => $user->isAdmin(),
            'printings' => CardPrinting::query()->with(['card', 'set', 'rarity', 'language'])->latest('id')->limit(500)->get()->map(fn ($p): array => ['id' => $p->id, 'label' => $p->card->name.' · '.$p->set->code.' '.$p->card_number.' · '.$p->rarity->name.' · '.$p->language->code, 'card_id' => $p->card_id]),
            'conditions' => CardCondition::query()->orderBy('sort_order')->get(['id', 'name', 'abbreviation']),
            'sets' => CardSet::query()->orderBy('name')->get(['id', 'name', 'code']),
            'languages' => Language::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'code']),
            'archetypes' => Archetype::query()->orderBy('name')->get(['id', 'name']),
            'editions' => CardEdition::options(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeProduct(Product $product): array
    {
        return [
            'id' => $product->id, 'ulid' => $product->ulid, 'type' => $product->type->value, 'name' => $product->name,
            'owner_id' => $product->owner_id,
            'slug' => $product->slug, 'sku' => $product->sku, 'category_id' => $product->category_id,
            'short_description' => $product->short_description, 'description' => $product->description,
            'price_cents' => $product->price_cents, 'original_price_cents' => $product->original_price_cents,
            'stock_quantity' => $product->stock_quantity, 'low_stock_threshold' => $product->low_stock_threshold,
            'status' => $product->status->value, 'is_featured' => $product->is_featured,
            'release_date' => $product->release_date?->toDateString(),
            'weight_grams' => $product->weight_grams, 'meta_title' => $product->meta_title, 'meta_description' => $product->meta_description,
            'detail' => $product->resolveDetail()?->toArray() ?? [], 'deck_cards' => $product->deck?->deckCards->map(fn ($row): array => ['card_id' => $row->card_id, 'card_printing_id' => $row->card_printing_id, 'zone' => $row->zone->value, 'quantity' => $row->quantity])->all() ?? [],
            'lot_items' => $product->lotItems->map(fn ($row): array => ['card_id' => $row->card_id, 'description' => $row->description, 'quantity' => $row->quantity])->all(),
            'images' => $product->images->map(fn ($image): array => ['id' => $image->id, 'path' => $image->path, 'thumb_path' => $image->thumb_path, 'alt' => $image->alt, 'sort_order' => $image->sort_order, 'is_primary' => $image->is_primary])->all(),
            'card_artworks' => $product->singleDetail?->cardPrinting?->card?->artworks->map(fn ($artwork): array => ['id' => $artwork->id, 'path' => $artwork->path, 'thumb_path' => $artwork->thumb_path, 'source_url' => $artwork->source_url, 'is_primary' => $artwork->is_primary])->values()->all() ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function ownershipData(array $data, User $user): array
    {
        if (! $user->isAdmin()) {
            $data['owner_id'] = $user->id;
        }

        return $data;
    }

    private function authorizeProduct(User $user, Product $product, string $permission): void
    {
        abort_unless($user->isAdmin() || ($user->hasPermission($permission) && (int) $product->owner_id === (int) $user->id), 404);
    }

    /** @param array<string, mixed> $data */
    private function adjustPrice(Product $product, array $data): void
    {
        $amount = (float) $data['adjustment_value'];
        $change = $data['adjustment_type'] === 'percent' ? (int) round($product->price_cents * $amount / 100) : (int) round($amount * 100);
        $product->price_cents = max(0, $product->price_cents + ($data['direction'] === 'decrease' ? -$change : $change));
        $product->save();
    }
}
