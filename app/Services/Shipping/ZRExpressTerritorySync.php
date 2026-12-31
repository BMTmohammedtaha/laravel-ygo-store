<?php

namespace App\Services\Shipping;

use App\Models\Baladiya;
use App\Models\Wilaya;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ZRExpressTerritorySync
{
    public function __construct(private readonly ZRExpressClient $client) {}

    /** @return array{matched: int, unavailable: int} */
    public function sync(): array
    {
        $remote = [];
        for ($page = 1; ; $page++) {
            $result = $this->client->territories($page);
            array_push($remote, ...$result['items']);
            if (! $result['has_next']) {
                break;
            }
        }

        $remoteWilayas = collect($remote)
            ->filter(fn (array $row): bool => strtolower((string) ($row['level'] ?? '')) === 'wilaya')
            ->keyBy(fn (array $row): string => $this->normalize((string) ($row['name'] ?? '')));
        $localWilayas = Wilaya::query()->get();
        $wilayaIds = [];

        foreach ($localWilayas as $wilaya) {
            $match = $remoteWilayas->get($this->normalize($wilaya->name_fr));
            if (is_array($match) && is_string($match['id'] ?? null)) {
                $wilayaIds[$match['id']] = $wilaya->id;
            }
        }

        $remoteCommunes = collect($remote)
            ->filter(fn (array $row): bool => strtolower((string) ($row['level'] ?? '')) === 'commune')
            ->groupBy(fn (array $row): string => $this->normalize((string) ($row['name'] ?? '')));
        $matched = 0;

        DB::transaction(function () use ($localWilayas, $wilayaIds, $remoteCommunes, &$matched): void {
            foreach ($localWilayas as $wilaya) {
                $remoteWilaya = $wilayaIds;
                $wilaya->zr_territory_id = array_search($wilaya->id, $remoteWilaya, true) ?: null;
                $wilaya->save();
            }

            foreach (Baladiya::query()->with('wilaya')->get() as $baladiya) {
                $nameMatches = $remoteCommunes->get($this->normalize($baladiya->name_fr), collect());
                $match = collect($nameMatches)->first(function (array $row) use ($baladiya, $wilayaIds): bool {
                    return ($wilayaIds[(string) ($row['parentId'] ?? '')] ?? null) === $baladiya->wilaya_id;
                });
                $baladiya->zr_territory_id = is_array($match) && is_string($match['id'] ?? null)
                    ? $match['id']
                    : null;
                if ($baladiya->zr_territory_id !== null) {
                    $matched++;
                }
                $baladiya->save();
            }
        });

        return ['matched' => $matched, 'unavailable' => Baladiya::query()->whereNull('zr_territory_id')->count()];
    }

    private function normalize(string $value): string
    {
        return Str::of($value)->ascii()->lower()->replaceMatches('/[^a-z0-9]/', '')->toString();
    }
}
