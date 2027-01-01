<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CardSet;
use App\Services\ActivityLogger;
use App\Services\Cards\YgoProDeckSetSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CardSetController extends Controller
{
    public function sync(YgoProDeckSetSyncService $sync): JsonResponse
    {
        return response()->json($sync->sync());
    }

    public function index(): Response
    {
        return Inertia::render('admin/card-sets/index', ['sets' => CardSet::query()->withCount('printings')->orderByDesc('release_date')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $set = CardSet::query()->create($this->rules($request));
        app(ActivityLogger::class)->log('card_set.created', 'Card set created', $set);

        return back()->with('success', 'Card set created.');
    }

    public function update(Request $request, CardSet $cardSet): RedirectResponse
    {
        $cardSet->update($this->rules($request, $cardSet));
        app(ActivityLogger::class)->log('card_set.updated', 'Card set updated', $cardSet);

        return back()->with('success', 'Card set updated.');
    }

    public function destroy(CardSet $cardSet): RedirectResponse
    {
        DB::transaction(function () use ($cardSet): void {
            $printingIds = $cardSet->printings()->orderBy('id')->lockForUpdate()->pluck('id');
            $hasProductReferences = DB::table('product_set_details')->where('card_set_id', $cardSet->id)->exists()
                || DB::table('sealed_product_details')->where('card_set_id', $cardSet->id)->exists()
                || DB::table('product_single_details')->whereIn('card_printing_id', $printingIds)->exists();
            $hasDeckReferences = DB::table('deck_cards')->whereIn('card_printing_id', $printingIds)->exists();
            if ($hasProductReferences || $hasDeckReferences) {
                throw ValidationException::withMessages(['set' => 'This set has printings used by products or decks. Remove those references before deleting it.']);
            }
            $cardSet->printings()->delete();
            $cardSet->delete();
        });
        app(ActivityLogger::class)->log('card_set.deleted', 'Card set deleted', $cardSet);

        return back()->with('success', 'Card set deleted.');
    }

    /** @return array<string, mixed> */
    private function rules(Request $request, ?CardSet $set = null): array
    {
        $id = $set?->id;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('card_sets', 'slug')->ignore($id)],
            'code' => ['required', 'string', 'max:20', Rule::unique('card_sets', 'code')->ignore($id)],
            'release_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'total_cards' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['boolean'],
            'image_path' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
