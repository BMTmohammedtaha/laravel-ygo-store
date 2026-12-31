<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Models\Archetype;
use App\Models\CardCondition;
use App\Models\CardRarity;
use App\Models\Language;
use App\Models\ProductCategory;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReferenceDataController extends Controller
{
    private const MODELS = [
        'archetypes' => Archetype::class,
        'rarities' => CardRarity::class,
        'conditions' => CardCondition::class,
        'languages' => Language::class,
        'categories' => ProductCategory::class,
    ];

    public function index(string $kind): Response
    {
        $model = $this->model($kind);

        return Inertia::render('admin/references/index', [
            'kind' => $kind,
            'items' => $model::query()->withCount($kind === 'categories' ? ['products', 'children'] : [])->orderBy('name')->get(),
            'types' => ProductType::options(),
        ]);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        $model = $this->model($kind);
        $item = $model::query()->create($this->validateData($request, $kind));
        app(ActivityLogger::class)->log('reference.created', 'Reference record created', $item, ['kind' => $kind]);

        return back()->with('success', 'Reference record created.');
    }

    public function update(Request $request, string $id, string $kind): RedirectResponse
    {
        $model = $this->model($kind);
        $item = $model::query()->findOrFail((int) $id);
        $data = $this->validateData($request, $kind, $item);
        if ($kind === 'categories' && (int) ($data['parent_id'] ?? 0) === (int) $id) {
            return back()->withErrors(['parent_id' => 'A category cannot be its own parent.']);
        }
        $item->update($data);
        app(ActivityLogger::class)->log('reference.updated', 'Reference record updated', $item, ['kind' => $kind]);

        return back()->with('success', 'Reference record updated.');
    }

    public function destroy(string $id, string $kind): RedirectResponse
    {
        $model = $this->model($kind);
        $item = $model::query()->findOrFail((int) $id);
        if ($this->isReferenced($kind, $item)) {
            return back()->withErrors(['reference' => 'This record is still used by catalog data and cannot be deleted.']);
        }
        $item->delete();
        app(ActivityLogger::class)->log('reference.deleted', 'Reference record deleted', $item, ['kind' => $kind]);

        return back()->with('success', 'Reference record deleted.');
    }

    /** @return class-string<Model> */
    private function model(string $kind): string
    {
        abort_unless(isset(self::MODELS[$kind]), 404);

        return self::MODELS[$kind];
    }

    /** @return array<string, mixed> */
    private function validateData(Request $request, string $kind, ?Model $item = null): array
    {
        $common = match ($kind) {
            'archetypes' => ['name' => ['required', 'string', 'max:255', 'unique:archetypes,name,'.($item?->getKey() ?? 'NULL')], 'description' => ['nullable', 'string']],
            'rarities' => ['name' => ['required', 'string', 'max:100', 'unique:card_rarities,name,'.($item?->getKey() ?? 'NULL')], 'abbreviation' => ['nullable', 'string', 'max:20'], 'sort_order' => ['integer', 'min:0', 'max:65535']],
            'conditions' => ['name' => ['required', 'string', 'max:50', 'unique:card_conditions,name,'.($item?->getKey() ?? 'NULL')], 'abbreviation' => ['required', 'string', 'max:10'], 'sort_order' => ['integer', 'min:0', 'max:65535']],
            'languages' => ['code' => ['required', 'string', 'max:10', 'unique:languages,code,'.($item?->getKey() ?? 'NULL')], 'name' => ['required', 'string', 'max:255', 'unique:languages,name,'.($item?->getKey() ?? 'NULL')], 'is_active' => ['boolean'], 'sort_order' => ['integer', 'min:0', 'max:65535']],
            'categories' => ['name' => ['required', 'string', 'max:255'], 'parent_id' => ['nullable', 'integer', 'exists:product_categories,id'], 'description' => ['nullable', 'string'], 'product_type' => ['nullable', 'in:'.implode(',', ProductType::values())], 'sort_order' => ['integer', 'min:0', 'max:65535'], 'is_active' => ['boolean']],
            default => abort(404),
        };
        $data = Validator::make($request->all(), $common)->validate();
        if ($kind === 'categories' && $item !== null && isset($data['parent_id'])) {
            $childIds = ProductCategory::query()->where('parent_id', $item->getKey())->pluck('id');
            if ($childIds->contains((int) $data['parent_id'])) {
                return throw ValidationException::withMessages(['parent_id' => 'A category cannot be moved under its child.']);
            }
        }

        return $data;
    }

    private function isReferenced(string $kind, Model $item): bool
    {
        $id = $item->getKey();

        return match ($kind) {
            'archetypes' => DB::table('cards')->where('archetype_id', $id)->exists(),
            'rarities' => DB::table('card_printings')->where('rarity_id', $id)->exists(),
            'conditions' => DB::table('product_single_details')->where('condition_id', $id)->exists() || DB::table('lot_details')->where('condition_id', $id)->exists(),
            'languages' => DB::table('card_printings')->where('language_id', $id)->exists() || DB::table('sealed_product_details')->where('language_id', $id)->exists() || DB::table('lot_details')->where('language_id', $id)->exists(),
            // Product and child category foreign keys use nullOnDelete, so the
            // category can be removed without deleting the related records.
            'categories' => false,
            default => true,
        };
    }
}
