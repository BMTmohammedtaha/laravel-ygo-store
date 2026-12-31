<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CardEdition;
use App\Http\Controllers\Controller;
use App\Services\Cards\YgoProDeckCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class YgoProDeckController extends Controller
{
    public function search(Request $request, YgoProDeckCatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['name', 'id', 'code'])],
            'q' => ['required', 'string', 'min:1', 'max:100'],
        ]);
        if ($data['mode'] === 'id' && ! ctype_digit($data['q'])) {
            return response()->json(['message' => 'Enter a numeric YGOPRODeck card ID.'], 422);
        }

        try {
            return response()->json(['data' => $catalog->search($data['mode'], $data['q'], $request->user())]);
        } catch (Throwable $exception) {
            Log::warning('YGOPRODeck card search failed', ['reason' => $exception->getMessage()]);

            return response()->json(['message' => 'YGOPRODeck is unavailable right now. Try again in a moment.'], 503);
        }
    }

    public function stage(Request $request, YgoProDeckCatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'card_id' => ['required', 'integer', 'min:1'],
            'provider_set_code' => ['required', 'string', 'max:30'],
            'local_set_code' => ['required', 'string', 'max:30'],
            'language_id' => ['required', 'integer', 'exists:languages,id'],
            'edition' => ['required', Rule::enum(CardEdition::class)],
        ]);

        try {
            return response()->json(['data' => $catalog->stage(
                (int) $request->user()->id,
                (int) $data['card_id'],
                $data['provider_set_code'],
                $data['local_set_code'],
                (int) $data['language_id'],
                $data['edition'],
            )]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('YGOPRODeck card staging failed', ['reason' => $exception->getMessage()]);

            return response()->json(['message' => 'The card data or image could not be staged. Try another result.'], 503);
        }
    }
}
