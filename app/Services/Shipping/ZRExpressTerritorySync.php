<?php

namespace App\Services\Shipping;

use App\Models\Baladiya;
use App\Models\Wilaya;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ZRExpressTerritorySync
{
    /** @var array<string, string> */
    private const WILAYA_ALIASES = [
        'elmghair' => 'elmeghaier',
        'elmeniaa' => 'elmenia',
    ];

    public function __construct(private readonly ZRExpressClient $client) {}

    /** @return array{matched: int, unavailable: int} */
    public function sync(): array
    {
        $remote = $this->fetchRemoteRows();
        $remoteWilayaIds = $this->remoteWilayaIds($remote);
        $localWilayas = Wilaya::query()->orderBy('id')->get();
        $wilayaTerritories = [];
        $usedWilayaTerritories = [];

        foreach ($localWilayas as $wilaya) {
            $key = $this->normalize($wilaya->name_fr);
            $key = self::WILAYA_ALIASES[$key] ?? $key;
            $remoteId = $remoteWilayaIds[$key] ?? null;

            if ($remoteId !== null && ! isset($usedWilayaTerritories[$remoteId])) {
                $wilayaTerritories[$wilaya->id] = $remoteId;
                $usedWilayaTerritories[$remoteId] = true;
            }
        }

        $communesByFrench = [];
        $communesByArabic = [];
        $communeParents = [];

        foreach ($remote as $row) {
            if (strtolower((string) ($row['level'] ?? '')) !== 'commune') {
                continue;
            }

            $id = $row['id'] ?? null;
            $parentId = $row['parentId'] ?? null;

            if (! is_string($id) || ! is_string($parentId)) {
                continue;
            }

            $communeParents[$id] = $parentId;
            $frenchKey = $this->normalize(is_string($row['name'] ?? null) ? $row['name'] : '');
            if ($frenchKey !== '') {
                $communesByFrench[$frenchKey][] = ['id' => $id, 'parent_id' => $parentId];
            }

            $arabicKey = $this->normalizeArabic(is_string($row['nameArabic'] ?? null) ? $row['nameArabic'] : '');
            if ($arabicKey !== '') {
                $communesByArabic[$arabicKey][] = ['id' => $id, 'parent_id' => $parentId];
            }
        }

        $baladiyas = Baladiya::query()->orderBy('id')->get();
        $matches = [];
        $usedCommunes = [];

        foreach ($baladiyas as $baladiya) {
            $remoteParent = $wilayaTerritories[$baladiya->wilaya_id] ?? null;
            if ($remoteParent === null) {
                continue;
            }

            $communeId = $this->firstUnusedForParent(
                $communesByFrench[$this->normalize($baladiya->name_fr)] ?? [],
                $remoteParent,
                $usedCommunes,
            );

            if ($communeId === null) {
                $arabicKey = $this->normalizeArabic((string) $baladiya->name_ar);
                if ($arabicKey !== '') {
                    $communeId = $this->firstUnusedForParent(
                        $communesByArabic[$arabicKey] ?? [],
                        $remoteParent,
                        $usedCommunes,
                    );
                }
            }

            if ($communeId !== null) {
                $matches[$baladiya->id] = [
                    'territory_id' => $communeId,
                    'parent_id' => $communeParents[$communeId] ?? $remoteParent,
                ];
                $usedCommunes[$communeId] = true;
            }
        }

        foreach ($baladiyas as $baladiya) {
            if (isset($matches[$baladiya->id])) {
                continue;
            }

            $french = $this->unusedCandidates(
                $communesByFrench[$this->normalize($baladiya->name_fr)] ?? [],
                $usedCommunes,
            );
            $arabicKey = $this->normalizeArabic((string) $baladiya->name_ar);
            $arabic = $arabicKey === ''
                ? []
                : $this->unusedCandidates($communesByArabic[$arabicKey] ?? [], $usedCommunes);

            $frenchId = count($french) === 1 ? $french[0]['id'] : null;
            $arabicId = count($arabic) === 1 ? $arabic[0]['id'] : null;
            $communeId = null;

            if (count($french) === 1 && count($arabic) === 1) {
                if ($frenchId === $arabicId) {
                    $communeId = $frenchId;
                }
            } elseif (count($french) === 1 && $arabic === []) {
                $communeId = $frenchId;
            } elseif ($french === [] && count($arabic) === 1) {
                $communeId = $arabicId;
            }

            if ($communeId !== null) {
                $matches[$baladiya->id] = [
                    'territory_id' => $communeId,
                    'parent_id' => $communeParents[$communeId] ?? null,
                ];
                $usedCommunes[$communeId] = true;
            }
        }

        DB::transaction(function () use ($localWilayas, $wilayaTerritories, $baladiyas, $matches): void {
            Wilaya::query()->update(['zr_territory_id' => null]);
            Baladiya::query()->update([
                'zr_territory_id' => null,
                'zr_parent_territory_id' => null,
            ]);

            foreach ($localWilayas as $wilaya) {
                if (isset($wilayaTerritories[$wilaya->id])) {
                    Wilaya::query()
                        ->whereKey($wilaya->id)
                        ->update(['zr_territory_id' => $wilayaTerritories[$wilaya->id]]);
                }
            }

            foreach ($baladiyas as $baladiya) {
                if (isset($matches[$baladiya->id])) {
                    Baladiya::query()
                        ->whereKey($baladiya->id)
                        ->update([
                            'zr_territory_id' => $matches[$baladiya->id]['territory_id'],
                            'zr_parent_territory_id' => $matches[$baladiya->id]['parent_id'],
                        ]);
                }
            }
        });

        return [
            'matched' => count($matches),
            'unavailable' => Baladiya::query()->whereNull('zr_territory_id')->count(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function fetchRemoteRows(): array
    {
        $remote = [];

        for ($page = 1; ; $page++) {
            $result = $this->client->territories($page);
            array_push($remote, ...$result['items']);

            if (! $result['has_next']) {
                break;
            }
        }

        return $remote;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, string>
     */
    private function remoteWilayaIds(array $rows): array
    {
        $ids = [];

        foreach ($rows as $row) {
            if (strtolower((string) ($row['level'] ?? '')) !== 'wilaya') {
                continue;
            }

            $id = $row['id'] ?? null;
            $name = $row['name'] ?? null;

            if (! is_string($id) || ! is_string($name)) {
                continue;
            }

            $key = $this->normalize($name);
            if ($key !== '' && ! isset($ids[$key])) {
                $ids[$key] = $id;
            }
        }

        return $ids;
    }

    /**
     * @param  list<array{id: string, parent_id: string}>  $candidates
     * @param  array<string, bool>  $used
     */
    private function firstUnusedForParent(array $candidates, string $parentId, array $used): ?string
    {
        foreach ($candidates as $candidate) {
            if ($candidate['parent_id'] === $parentId && ! isset($used[$candidate['id']])) {
                return $candidate['id'];
            }
        }

        return null;
    }

    /**
     * @param  list<array{id: string, parent_id: string}>  $candidates
     * @param  array<string, bool>  $used
     * @return list<array{id: string, parent_id: string}>
     */
    private function unusedCandidates(array $candidates, array $used): array
    {
        return array_values(array_filter(
            $candidates,
            fn (array $candidate): bool => ! isset($used[$candidate['id']]),
        ));
    }

    private function normalize(string $value): string
    {
        return Str::of($value)->ascii()->lower()->replaceMatches('/[^a-z0-9]/', '')->toString();
    }

    private function normalizeArabic(string $value): string
    {
        return Str::of($value)
            ->replaceMatches('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '')
            ->replace(['أ', 'إ', 'آ', 'ٱ'], 'ا')
            ->replace('ى', 'ي')
            ->replace('ة', 'ه')
            ->lower()
            ->replaceMatches('/[^\p{Arabic}a-z0-9]/u', '')
            ->toString();
    }
}
