<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CardAttribute;
use App\Enums\CardEdition;
use App\Enums\CardType;
use App\Http\Controllers\Controller;
use App\Models\Archetype;
use App\Models\Card;
use App\Models\CardPrinting;
use App\Models\CardRarity;
use App\Models\CardSet;
use App\Models\Language;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CardController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Card::query()->with('archetype')->withCount('printings');
        if ($request->filled('search')) {
            $query->where('search_name', 'like', '%'.mb_strtolower((string) $request->input('search')).'%');
        }
        if ($request->filled('card_type')) {
            $query->where('card_type', $request->input('card_type'));
        }

        return Inertia::render('admin/cards/index', ['cards' => $query->orderBy('name')->paginate(25)->withQueryString(), 'filters' => $request->only(['search', 'card_type']), 'types' => CardType::options()]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/cards/form', ['mode' => 'create', 'card' => null] + $this->options());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->cardRules());
        $card = Card::query()->create($data);
        app(ActivityLogger::class)->log('card.created', 'Card created', $card, ['card_type' => $card->card_type->value]);

        return to_route('admin.cards.show', $card)->with('success', 'Card created.');
    }

    public function show(Card $card): Response
    {
        $card->load(['archetype', 'printings.set', 'printings.rarity', 'printings.language']);

        return Inertia::render('admin/cards/show', ['card' => $card, 'printings' => $card->printings->map(fn (CardPrinting $printing): array => [
            'id' => $printing->id, 'card_set_id' => $printing->card_set_id, 'set_name' => $printing->set->name,
            'set_code' => $printing->set_code, 'card_number' => $printing->card_number, 'rarity' => $printing->rarity->name,
            'language' => $printing->language->name, 'edition' => $printing->edition->value,
        ])] + $this->printingOptions());
    }

    public function edit(Card $card): Response
    {
        return Inertia::render('admin/cards/form', ['mode' => 'edit', 'card' => $card] + $this->options());
    }

    public function update(Request $request, Card $card): RedirectResponse
    {
        $card->update($request->validate($this->cardRules($card)));
        app(ActivityLogger::class)->log('card.updated', 'Card updated', $card, ['card_type' => $card->card_type->value]);

        return to_route('admin.cards.show', $card)->with('success', 'Card updated.');
    }

    public function destroy(Card $card): RedirectResponse
    {
        if ($card->printings()->exists() || DB::table('deck_cards')->where('card_id', $card->id)->exists() || DB::table('lot_items')->where('card_id', $card->id)->exists()) {
            throw ValidationException::withMessages(['card' => 'This card is used by a printing, deck or lot and cannot be deleted.']);
        }
        $card->delete();
        app(ActivityLogger::class)->log('card.deleted', 'Card deleted', $card);

        return to_route('admin.cards.index')->with('success', 'Card deleted.');
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['required', 'distinct', 'string', 'exists:cards,ulid'],
        ]);
        $deleted = DB::transaction(function () use ($data): array {
            $cards = Card::query()->whereIn('ulid', $data['ids'])->orderBy('id')->lockForUpdate()->get();
            if ($cards->count() !== count($data['ids'])) {
                throw ValidationException::withMessages(['ids' => 'Some selected cards are no longer available. Refresh the list and try again.']);
            }
            $cardIds = $cards->modelKeys();
            $printingIds = CardPrinting::query()->whereIn('card_id', $cardIds)->orderBy('id')->lockForUpdate()->pluck('id');
            $hasProductListings = DB::table('product_single_details')->whereIn('card_printing_id', $printingIds)->exists();
            $hasDeckReferences = DB::table('deck_cards')->where(function ($query) use ($cardIds, $printingIds): void {
                $query->whereIn('card_id', $cardIds)->orWhereIn('card_printing_id', $printingIds);
            })->exists();
            $hasLotReferences = DB::table('lot_items')->whereIn('card_id', $cardIds)->exists();
            if ($hasProductListings || $hasDeckReferences || $hasLotReferences) {
                throw ValidationException::withMessages(['ids' => 'One or more selected cards are used by a product, deck, or lot. Remove those references before deleting the selected cards. No cards were deleted.']);
            }

            CardPrinting::query()->whereIn('id', $printingIds)->delete();
            Card::query()->whereIn('id', $cardIds)->delete();

            return $cards->all();
        });

        foreach ($deleted as $card) {
            app(ActivityLogger::class)->log('card.deleted', 'Card deleted in bulk', $card);
        }
        app(ActivityLogger::class)->log('card.bulk_deleted', 'Cards deleted in bulk', null, ['count' => count($deleted)]);

        return to_route('admin.cards.index')->with('success', count($deleted).' cards and their unused printings deleted.');
    }

    public function storePrinting(Request $request, Card $card): RedirectResponse
    {
        $data = $request->validate($this->printingRules());
        CardPrinting::query()->create(['card_id' => $card->id] + $data);
        app(ActivityLogger::class)->log('card.printing_created', 'Card printing created', $card, ['card_number' => $data['card_number']]);

        return back()->with('success', 'Printing added.');
    }

    public function updatePrinting(Request $request, Card $card, CardPrinting $printing): RedirectResponse
    {
        abort_unless($printing->card_id === $card->id, 404);
        $data = $request->validate($this->printingRules($printing));
        $printing->update($data);
        app(ActivityLogger::class)->log('card.printing_updated', 'Card printing updated', $card, ['printing_id' => $printing->id]);

        return back()->with('success', 'Printing updated.');
    }

    public function destroyPrinting(Card $card, CardPrinting $printing): RedirectResponse
    {
        abort_unless($printing->card_id === $card->id, 404);
        if ($printing->singleDetail()->exists() || DB::table('deck_cards')->where('card_printing_id', $printing->id)->exists()) {
            throw ValidationException::withMessages(['printing' => 'This printing is used by a product and cannot be deleted.']);
        }
        $printing->delete();
        app(ActivityLogger::class)->log('card.printing_deleted', 'Card printing deleted', $card, ['printing_id' => $printing->id]);

        return back()->with('success', 'Printing deleted.');
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        return ['types' => CardType::options(), 'attributes' => CardAttribute::options(), 'archetypes' => Archetype::query()->orderBy('name')->get(['id', 'name'])];
    }

    /** @return array<string, mixed> */
    private function printingOptions(): array
    {
        return ['sets' => CardSet::query()->orderBy('name')->get(['id', 'name', 'code']), 'rarities' => CardRarity::query()->orderBy('sort_order')->get(['id', 'name']), 'languages' => Language::query()->orderBy('sort_order')->get(['id', 'name'])];
    }

    /** @return array<string, array<int, mixed>> */
    private function cardRules(?Card $card = null): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'card_type' => ['required', Rule::enum(CardType::class)], 'monster_type' => ['nullable', 'string', 'max:50'], 'attribute' => ['nullable', Rule::enum(CardAttribute::class)], 'level' => ['nullable', 'integer', 'between:0,13'], 'rank' => ['nullable', 'integer', 'between:0,13'], 'link_rating' => ['nullable', 'integer', 'between:1,8'], 'atk' => ['nullable', 'integer', 'min:0'], 'def' => ['nullable', 'integer', 'min:0'], 'archetype_id' => ['nullable', 'exists:archetypes,id'], 'card_text' => ['nullable', 'string'], 'description' => ['nullable', 'string'], 'image_source_url' => ['nullable', 'url', 'max:2048'], 'status' => ['required', 'in:active,pending_purchase,archived']];
    }

    /** @return array<string, array<int, mixed>> */
    private function printingRules(?CardPrinting $printing = null): array
    {
        $id = $printing?->id;

        return ['card_set_id' => ['required', 'exists:card_sets,id'], 'set_code' => ['required', 'string', 'max:30'], 'card_number' => ['required', 'string', 'max:20'], 'rarity_id' => ['required', 'exists:card_rarities,id'], 'language_id' => ['required', 'exists:languages,id'], 'edition' => ['required', Rule::enum(CardEdition::class), Rule::unique('card_printings')->where(fn ($query) => $query->where('card_set_id', request('card_set_id'))->where('card_number', request('card_number'))->where('rarity_id', request('rarity_id'))->where('language_id', request('language_id')))->ignore($id)]];
    }
}
