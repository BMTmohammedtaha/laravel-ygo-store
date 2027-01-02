<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductType;
use App\Models\CardArtwork;
use App\Models\CardPrinting;
use App\Models\Product;
use App\Models\ProductSingleDetail;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $detail = (array) $this->input('detail', []);
        if (isset($detail['new_archetype_name']) && is_string($detail['new_archetype_name'])) {
            $detail['new_archetype_name'] = trim(preg_replace('/\s+/u', ' ', $detail['new_archetype_name']) ?? $detail['new_archetype_name']);
        }
        $this->merge([
            'price_cents' => $this->toCents($this->input('price')),
            'original_price_cents' => $this->filled('original_price') ? $this->toCents($this->input('original_price')) : null,
            'detail' => $detail,
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('products.manage') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $type = $this->input('type');
        $rules = [
            'type' => ['required', Rule::enum(ProductType::class)],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:products,slug'],
            'sku' => ['required', 'string', 'max:64', 'unique:products,sku'],
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'owner_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::prohibitedIf(fn (): bool => ! ($this->user()?->isAdmin() ?? false))],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'original_price' => ['nullable', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'original_price_cents' => ['nullable', 'integer', 'min:0'],
            'initial_stock' => ['nullable', 'integer', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['draft', 'active', 'pre-release', 'pending_purchase', 'archived'])],
            'release_date' => [Rule::requiredIf($this->input('status') === 'pre-release'), 'nullable', 'date'],
            'is_featured' => ['boolean'],
            'weight_grams' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'detail' => ['required', 'array'],
            'images' => ['sometimes', 'array', 'max:10'],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'product_image_url' => ['nullable', 'url', 'max:2048'],
            'card_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'deck_cards' => ['sometimes', 'array', 'max:200'],
            'deck_cards.*.card_id' => ['required_with:deck_cards', 'integer', 'exists:cards,id'],
            'deck_cards.*.card_printing_id' => ['nullable', 'integer', 'exists:card_printings,id'],
            'deck_cards.*.zone' => ['required_with:deck_cards', Rule::in(['main', 'extra', 'side'])],
            'deck_cards.*.quantity' => ['required_with:deck_cards', 'integer', 'between:1,99'],
            'lot_items' => ['sometimes', 'array', 'max:500'],
            'lot_items.*.card_id' => ['nullable', 'integer', 'exists:cards,id'],
            'lot_items.*.description' => ['nullable', 'string', 'max:255'],
            'lot_items.*.quantity' => ['required_with:lot_items', 'integer', 'between:1,99999'],
        ];

        foreach (match ($type) {
            'single' => [
                'card_printing_id' => ['nullable', 'required_without:detail.ygoprodeck_token', 'integer', 'exists:card_printings,id'],
                'condition_id' => ['required', 'integer', 'exists:card_conditions,id'],
                'archetype_id' => ['nullable', 'integer', 'exists:archetypes,id'],
                'new_archetype_name' => ['nullable', 'string', 'max:255'],
                'ygoprodeck_token' => ['nullable', 'uuid'],
                'card_artwork_id' => ['nullable', 'integer', 'exists:card_artworks,id'],
                'ygoprodeck_artwork_key' => ['nullable', 'string', 'max:100'],
                'card_image_url' => ['nullable', 'url', 'max:2048'],
            ],
            'deck' => ['format' => ['nullable', 'string', 'max:50'], 'deck_description' => ['nullable', 'string']],
            'set' => ['card_set_id' => ['required', 'integer', 'exists:card_sets,id'], 'includes_full_set' => ['boolean'], 'notes' => ['nullable', 'string']],
            'sealed' => ['card_set_id' => ['nullable', 'integer', 'exists:card_sets,id'], 'sealed_type' => ['required', Rule::in(['booster_box', 'booster_pack', 'tin', 'structure_deck', 'special_edition', 'other'])], 'language_id' => ['required', 'integer', 'exists:languages,id'], 'edition' => ['required', Rule::in(['first_edition', 'unlimited', 'limited'])], 'release_date' => ['nullable', 'date'], 'manufacturer' => ['nullable', 'string', 'max:255']],
            'lot' => ['card_count' => ['nullable', 'integer', 'min:0'], 'composition_description' => ['nullable', 'string'], 'condition_id' => ['nullable', 'integer', 'exists:card_conditions,id'], 'language_id' => ['nullable', 'integer', 'exists:languages,id']],
            'accessory' => ['accessory_type' => ['required', Rule::in(['playmat', 'sleeves', 'deck_box', 'binder', 'dice', 'other'])], 'brand' => ['nullable', 'string', 'max:255'], 'model' => ['nullable', 'string', 'max:255'], 'color' => ['nullable', 'string', 'max:50'], 'dimensions' => ['nullable', 'string', 'max:100']],
            default => [],
        } as $key => $rule) {
            $rules['detail.'.$key] = $rule;
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $ownerId = $this->input('owner_id');
            $detail = (array) $this->input('detail', []);
            $owner = $ownerId === null ? null : User::query()->staff()->where('is_active', true)->whereKey($ownerId)->first();
            if ($ownerId !== null && $this->user()?->isAdmin() && ($owner === null || ! $owner->can('products.manage'))) {
                $validator->errors()->add('owner_id', 'Choose an active admin account as the product owner.');
            }
            if (! ($this->user()?->isAdmin() ?? false) && (
                filled($detail['ygoprodeck_token'] ?? null)
                || filled($detail['card_artwork_id'] ?? null)
                || filled($detail['ygoprodeck_artwork_key'] ?? null)
                || filled($detail['archetype_id'] ?? null)
                || filled($detail['new_archetype_name'] ?? null)
                || filled($detail['card_image_url'] ?? null)
                || $this->hasFile('card_image')
            )) {
                $validator->errors()->add('detail', 'Product-owner admins can use existing card printings but cannot change shared card catalog data.');
            }
            $type = $this->input('type');
            if ($type === 'single') {
                $tokenValue = trim((string) ($detail['ygoprodeck_token'] ?? ''));
                $artworkKeyValue = trim((string) ($detail['ygoprodeck_artwork_key'] ?? ''));
                $artworkId = $detail['card_artwork_id'] ?? null;
                $hasArtworkId = $artworkId !== null && $artworkId !== '' && is_scalar($artworkId);
                if ($tokenValue !== '' && $hasArtworkId) {
                    $validator->errors()->add('detail.card_artwork_id', 'Choose either a staged YGOPRODeck artwork or an existing card artwork, not both.');
                }
                if ($artworkKeyValue !== '' && $tokenValue === '') {
                    $validator->errors()->add('detail.ygoprodeck_artwork_key', 'Search for a YGOPRODeck card before choosing an artwork.');
                }
                if ($hasArtworkId) {
                    $cardId = null;
                    $printingId = $detail['card_printing_id'] ?? null;
                    if ($printingId !== null && $printingId !== '' && is_scalar($printingId)) {
                        $cardId = CardPrinting::query()->whereKey((int) $printingId)->value('card_id');
                    } elseif (($product = $this->route('product')) instanceof Product) {
                        $cardId = $product->singleDetail?->cardPrinting?->card_id;
                    }
                    if ($cardId !== null && ! CardArtwork::query()->whereKey((int) $artworkId)->where('card_id', $cardId)->exists()) {
                        $validator->errors()->add('detail.card_artwork_id', 'Choose an artwork that belongs to the selected card.');
                    }
                }
            }
            if ($type === 'single' && isset($detail['card_printing_id'], $detail['condition_id'])) {
                $duplicateQuery = ProductSingleDetail::query()
                    ->where('card_printing_id', $detail['card_printing_id'])
                    ->where('condition_id', $detail['condition_id']);
                $product = $this->route('product');
                if ($product instanceof Product) {
                    $duplicateQuery->where('product_id', '!=', $product->id);
                }
                if ($duplicateQuery->exists()) {
                    $validator->errors()->add('detail.condition_id', 'A listing already exists for this printing and condition.');
                }
            }
            if ($type === 'single' && ! empty($detail['archetype_id']) && trim((string) ($detail['new_archetype_name'] ?? '')) !== '') {
                $validator->errors()->add('detail.new_archetype_name', 'Choose an existing archetype or enter a new name, not both.');
            }
            foreach ((array) $this->input('deck_cards', []) as $index => $row) {
                if (isset($row['card_printing_id'], $row['card_id']) && ! CardPrinting::query()->whereKey($row['card_printing_id'])->where('card_id', $row['card_id'])->exists()) {
                    $validator->errors()->add("deck_cards.$index.card_printing_id", 'The printing must belong to the selected card.');
                }
            }
            foreach ((array) $this->input('lot_items', []) as $index => $row) {
                if (empty($row['card_id']) && trim((string) ($row['description'] ?? '')) === '') {
                    $validator->errors()->add("lot_items.$index.description", 'Enter a card or a description for each lot item.');
                }
            }
        });
    }

    /** @return array<string, mixed> */
    public function productData(): array
    {
        $data = $this->validated();
        $detailKeys = array_keys($this->rules());
        $detail = [];
        foreach ($detailKeys as $key) {
            if (str_starts_with($key, 'detail.')) {
                $name = substr($key, 7);
                if (array_key_exists($name, $data['detail'] ?? [])) {
                    $detail[$name] = $data['detail'][$name];
                }
            }
        }
        $data['detail'] = $detail;
        unset($data['price'], $data['original_price'], $data['images'], $data['product_image_url'], $data['card_image']);

        return $data;
    }

    private function toCents(mixed $value): ?int
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }
        $parts = explode('.', (string) $value, 2);
        if (! ctype_digit($parts[0])) {
            return null;
        }
        $fraction = str_pad($parts[1] ?? '', 2, '0');

        return ((int) $parts[0] * 100) + (int) substr($fraction, 0, 2);
    }
}
