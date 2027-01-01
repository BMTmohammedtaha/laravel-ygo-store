<?php

namespace App\Services\Cards;

use App\Models\CardSet;
use App\Services\Images\ImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class YgoProDeckSetSyncService
{
    public function __construct(private readonly ImageProcessor $images) {}

    /** @return array{synced: int, errors: list<string>} */
    public function sync(): array
    {
        try {
            $sets = app(YgoProDeckClient::class)->cardSets();
        } catch (Throwable $exception) {
            return ['synced' => 0, 'errors' => ['Catalog request failed: '.$exception->getMessage()]];
        }

        $synced = 0;
        $errors = [];
        foreach ($sets as $row) {
            $name = trim((string) ($row['set_name'] ?? ''));
            $code = strtoupper(trim((string) ($row['set_code'] ?? '')));
            if ($name === '' || preg_match('/^[A-Z0-9-]{1,20}$/', $code) !== 1) {
                $errors[] = 'Skipped malformed set entry.';

                continue;
            }

            try {
                $image = null;
                $existing = CardSet::query()->where('code', $code)->first();
                if ($existing === null) {
                    $existing = CardSet::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
                }
                if ($existing === null || blank($existing->image_path)) {
                    try {
                        $image = $this->downloadImage($code);
                    } catch (Throwable $imageException) {
                        $errors[] = $code.' image: '.$imageException->getMessage();
                        logger()->warning('YGOPRODeck set image sync failed', ['code' => $code, 'exception' => $imageException->getMessage()]);
                    }
                }

                DB::transaction(function () use ($row, $name, $code, $existing, $image): void {
                    $set = CardSet::query()->where('code', $code)->lockForUpdate()->first()
                        ?? ($existing === null ? null : CardSet::query()->lockForUpdate()->find($existing->id));
                    $date = $this->validDate($row['tcg_date'] ?? null);
                    $count = filter_var($row['num_of_cards'] ?? null, FILTER_VALIDATE_INT);
                    $values = [];
                    if ($set === null) {
                        $values = [
                            'name' => $name,
                            'code' => $code,
                            'release_date' => $date,
                            'total_cards' => $count === false || $count < 0 ? 0 : min(65535, $count),
                            'image_path' => $image['path'] ?? null,
                            'image_thumb_path' => $image['thumb'] ?? null,
                            'is_active' => true,
                        ];
                        CardSet::query()->create($values);

                        return;
                    }

                    // Provider data only fills gaps; staff-curated values stay intact.
                    if (blank($set->name)) {
                        $set->name = $name;
                    }
                    if (blank($set->code)) {
                        $set->code = $code;
                    }
                    if (blank($set->release_date) && $date !== null) {
                        $set->release_date = $date;
                    }
                    if ((int) $set->total_cards === 0 && $count !== false && $count >= 0) {
                        $set->total_cards = min(65535, $count);
                    }
                    if (blank($set->image_path) && isset($image['path'])) {
                        $set->image_path = $image['path'];
                        $set->image_thumb_path = $image['thumb'];
                    }
                    $set->save();
                });
                $synced++;
            } catch (Throwable $exception) {
                $errors[] = $code.': '.$exception->getMessage();
                logger()->warning('YGOPRODeck set sync failed', ['code' => $code, 'exception' => $exception->getMessage()]);
            }
        }

        return ['synced' => $synced, 'errors' => $errors];
    }

    /** @return array{path: string, thumb: string} */
    private function downloadImage(string $code): ?array
    {
        $url = 'https://images.ygoprodeck.com/images/sets/'.rawurlencode($code).'.jpg';
        $temporary = tempnam(sys_get_temp_dir(), 'ygo_set_');
        if (! is_string($temporary)) {
            throw new \RuntimeException('Could not stage set image.');
        }
        try {
            $response = Http::connectTimeout(3)->timeout(10)->retry(2, 250, throw: false)
                ->withOptions(['allow_redirects' => false, 'sink' => $temporary])->get($url);
            $size = filesize($temporary);
            if (! $response->successful() || $size === false || $size < 1 || $size > 5_000_000) {
                throw new \RuntimeException('Set image could not be downloaded within the size limit.');
            }
            $mime = mime_content_type($temporary);
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw new \RuntimeException('Set image has an unsupported format.');
            }
            $processed = $this->images->storeUploadedImage(new UploadedFile($temporary, Str::slug($code).'.jpg', $mime, null, true), 'card-sets/ygoprodeck', ['max_bytes' => 5_000_000]);

            return ['path' => $processed->path, 'thumb' => $processed->thumbPath];
        } finally {
            @unlink($temporary);
        }
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
