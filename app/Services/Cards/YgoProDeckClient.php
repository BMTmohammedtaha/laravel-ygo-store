<?php

namespace App\Services\Cards;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class YgoProDeckClient
{
    private const BASE_URL = 'https://db.ygoprodeck.com/api/v7/';

    /** @return list<array<string, mixed>> */
    public function search(string $mode, string $query): array
    {
        if ($mode === 'id') {
            $card = $this->cardById((int) $query);

            return $card === null ? [] : [$card];
        }

        if ($mode === 'code') {
            $searchCode = $this->englishSetCode($query);
            $printingRows = $this->getList('cardsetsinfo.php', ['setcode' => $searchCode]);
            $cards = [];
            foreach ($printingRows as $printing) {
                $id = (int) ($printing['id'] ?? 0);
                if ($id < 1) {
                    continue;
                }
                $card = $this->cardById($id);
                if ($card !== null) {
                    $card['_matched_printing'] = $printing;
                    $cards[$id] = $card;
                }
            }

            return array_values($cards);
        }

        return $this->getList('cardinfo.php', ['fname' => trim($query), 'num' => 20, 'offset' => 0]);
    }

    /** @return array<string, mixed>|null */
    public function cardById(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }

        return $this->getList('cardinfo.php', ['id' => $id])[0] ?? null;
    }

    /** @return array<string, mixed>|null */
    public function cardByName(string $name): ?array
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        return $this->getList('cardinfo.php', ['name' => $name])[0] ?? null;
    }

    /** @return list<array<string, mixed>> */
    public function cardSets(): array
    {
        return $this->getList('cardsets.php', []);
    }

    public function englishSetCode(string $code): string
    {
        $code = strtoupper(trim($code));
        if (preg_match('/^([A-Z0-9]+)-(?:(EN|FR|DE|IT|PT|ES|JA|KO))?([A-Z0-9]+)$/', $code, $matches) !== 1) {
            throw new RuntimeException('Enter a valid set code, such as LCKC-EN008 or LCKC-008.');
        }

        return $matches[1].'-EN'.$matches[3];
    }

    /** @param array<string, int|string> $parameters
     * @return list<array<string, mixed>>
     */
    private function getList(string $endpoint, array $parameters): array
    {
        ksort($parameters);
        $key = 'ygoprodeck:v7:'.sha1($endpoint.'?'.http_build_query($parameters));

        return Cache::remember($key, now()->addHours(6), function () use ($endpoint, $parameters): array {
            $response = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(8)
                ->retry(3, 250, throw: false)
                ->get(self::BASE_URL.$endpoint, $parameters);

            if ($response->status() === 400) {
                return [];
            }
            if (! $response->successful()) {
                throw new RuntimeException('YGOPRODeck is temporarily unavailable. Try again in a moment.');
            }
            if (strlen($response->body()) > 10_000_000) {
                throw new RuntimeException('YGOPRODeck returned a response larger than the accepted limit.');
            }

            $payload = $response->json();
            if (is_array($payload) && array_is_list($payload)) {
                return array_values(array_filter($payload, 'is_array'));
            }
            if (is_array($payload) && isset($payload['data']) && is_array($payload['data'])) {
                return array_values(array_filter($payload['data'], 'is_array'));
            }

            // cardsetsinfo.php returns a single printing as an object, unlike
            // cardinfo.php which returns a {data: [...]} envelope.
            if (is_array($payload) && isset($payload['id']) && (isset($payload['set_code']) || isset($payload['name']))) {
                return [$payload];
            }

            if (is_array($payload) && isset($payload['error'])) {
                return [];
            }

            throw new RuntimeException('YGOPRODeck returned data in an unexpected format.');
        });
    }
}
