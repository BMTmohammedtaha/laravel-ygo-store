<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CardController extends Controller
{
    public function index(Request $request): Response
    {
        $cards = Card::query()
            ->visible()
            ->with('archetype')
            ->latest()
            ->paginate(24)
            ->withQueryString()
            ->through(fn (Card $card): array => [
                'id' => $card->id,
                'name' => $card->name,
                'slug' => $card->slug,
                'status' => $card->status,
                'card_type' => $card->card_type->value,
                'attribute' => $card->attribute?->value,
                'level' => $card->level,
                'rank' => $card->rank,
                'link_rating' => $card->link_rating,
                'atk' => $card->atk,
                'def' => $card->def,
                'image_path' => $card->image_path,
                'archetype' => $card->archetype?->name,
            ]);

        return Inertia::render('storefront/cards/index', [
            'cards' => $cards,
        ]);
    }

    public function show(Card $card): Response
    {
        abort_unless($card->isVisiblePublicly(), 404);

        $card->load(['archetype', 'printings.set', 'printings.rarity', 'printings.language']);

        $listings = Product::query()
            ->visible()
            ->whereHas('singleDetail.cardPrinting', fn ($query) => $query->where('card_id', $card->id))
            ->with([
                'images',
                'singleDetail.condition',
                'singleDetail.cardPrinting.set',
                'singleDetail.cardPrinting.rarity',
                'singleDetail.cardPrinting.language',
            ])
            ->orderBy('price_cents')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'ulid' => $product->ulid,
                'name' => $product->name,
                'price_cents' => $product->price_cents,
                'stock_quantity' => $product->stock_quantity,
                'availability' => $product->availability()->value,
                'condition' => $product->singleDetail?->condition?->name,
                'set_name' => $product->singleDetail?->cardPrinting?->set?->name,
                'set_code' => $product->singleDetail?->cardPrinting?->set_code,
                'rarity' => $product->singleDetail?->cardPrinting?->rarity?->name,
                'language' => $product->singleDetail?->cardPrinting?->language?->name,
                'image_path' => $product->images->first()->path ?? $card->image_path,
            ]);

        return Inertia::render('storefront/cards/show', [
            'card' => [
                'id' => $card->id,
                'name' => $card->name,
                'slug' => $card->slug,
                'status' => $card->status,
                'card_type' => $card->card_type->value,
                'attribute' => $card->attribute?->value,
                'level' => $card->level,
                'rank' => $card->rank,
                'link_rating' => $card->link_rating,
                'atk' => $card->atk,
                'def' => $card->def,
                'card_text' => $card->card_text,
                'description' => $card->description,
                'image_path' => $card->image_path,
                'archetype' => $card->archetype?->name,
            ],
            'listings' => $listings,
        ]);
    }
}
