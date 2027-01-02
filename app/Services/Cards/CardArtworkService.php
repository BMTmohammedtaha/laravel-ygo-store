<?php

namespace App\Services\Cards;

use App\Models\Card;
use App\Models\CardArtwork;
use App\Services\Images\ImageProcessor;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CardArtworkService
{
    public const MAX_ARTWORKS = 24;

    public function __construct(private readonly ImageProcessor $images) {}

    /**
     * @param  array<string, mixed>  $card
     * @return list<array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string}>
     */
    public function downloadProviderArtworks(array $card, int $cardId, string $errorKey = 'detail.ygoprodeck_card_id'): array
    {
        $images = $card['card_images'] ?? [];
        if (! is_array($images)) {
            return [];
        }

        $artworks = [];
        $seenProviderIds = [];
        $seenUrls = [];

        foreach ($images as $image) {
            if (count($artworks) >= self::MAX_ARTWORKS) {
                break;
            }
            if (! is_array($image)) {
                continue;
            }

            $url = trim((string) ($image['image_url'] ?? ''));
            if ($url === '') {
                continue;
            }

            $providerArtworkId = $this->providerArtworkId($image['id'] ?? null);
            if ($providerArtworkId !== null && isset($seenProviderIds[$providerArtworkId])) {
                continue;
            }
            if (isset($seenUrls[$url])) {
                continue;
            }

            $key = $this->artworkKey($providerArtworkId, $url);
            [$path, $thumbPath] = $this->downloadImage(
                $url,
                'cards/ygoprodeck/'.$cardId.'/'.$key,
                $errorKey,
            );

            $artworks[] = [
                'key' => $key,
                'provider_artwork_id' => $providerArtworkId,
                'source_url' => $url,
                'path' => $path,
                'thumb_path' => $thumbPath,
            ];

            $seenUrls[$url] = true;
            if ($providerArtworkId !== null) {
                $seenProviderIds[$providerArtworkId] = true;
            }
        }

        return $artworks;
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function downloadCardImage(string $url, int $cardId, string $errorKey = 'detail.ygoprodeck_card_id'): array
    {
        return $this->downloadImage($url, 'cards/ygoprodeck/'.$cardId, $errorKey);
    }

    /**
     * @param  list<array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string|null}>  $artworks
     * @return array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string|null}|null
     */
    public function findArtwork(array $artworks, ?string $key): ?array
    {
        $key = $key === null ? null : trim($key);
        if ($key === null || $key === '') {
            return null;
        }

        foreach ($artworks as $artwork) {
            if ($artwork['key'] === $key) {
                return $artwork;
            }
        }

        return null;
    }

    /**
     * @param  list<array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string|null}>  $artworks
     */
    public function defaultKey(?Card $card, array $artworks): ?string
    {
        if ($artworks === []) {
            return null;
        }

        if ($card !== null) {
            $primary = $card->artworks()->where('is_primary', true)->first();
            if ($primary !== null) {
                foreach ($artworks as $artwork) {
                    if ($this->matchesExisting($primary, $artwork)) {
                        return $artwork['key'];
                    }
                }
            }
        }

        return $artworks[0]['key'];
    }

    /**
     * @param  list<array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string|null}>  $artworks
     */
    public function sync(
        Card $card,
        array $artworks,
        ?string $selectedKey = null,
        bool $preserveExistingPrimary = true,
        string $errorKey = 'detail.ygoprodeck_artwork_key',
    ): ?CardArtwork {
        if ($artworks === []) {
            return null;
        }

        $selected = $this->resolveSelectedArtwork($card, $artworks, $selectedKey, $preserveExistingPrimary, $errorKey);

        return DB::transaction(function () use ($card, $artworks, $selected): CardArtwork {
            $existing = $card->artworks()->lockForUpdate()->get();
            $card->artworks()->update(['is_primary' => false]);
            $selectedModel = null;

            foreach ($artworks as $index => $artwork) {
                $row = $this->matchExisting($existing, $artwork);
                $values = [
                    'provider_artwork_id' => $artwork['provider_artwork_id'],
                    'source_url' => $artwork['source_url'],
                    'path' => $artwork['path'],
                    'thumb_path' => $artwork['thumb_path'],
                    'sort_order' => $index,
                    'is_primary' => $artwork['key'] === $selected['key'],
                ];

                if ($row === null) {
                    $row = $card->artworks()->create($values);
                } else {
                    $row->fill($values)->save();
                }

                if ($row->is_primary) {
                    $selectedModel = $row;
                }
            }

            if ($selectedModel === null) {
                throw new RuntimeException('The selected card artwork could not be saved.');
            }

            $card->forceFill([
                'image_path' => $selected['path'],
                'image_thumb_path' => $selected['thumb_path'],
                'image_source_url' => $selected['source_url'],
            ])->save();

            return $selectedModel;
        });
    }

    public function select(Card $card, int $artworkId, string $errorKey = 'detail.card_artwork_id'): CardArtwork
    {
        return DB::transaction(function () use ($card, $artworkId, $errorKey): CardArtwork {
            $artwork = $card->artworks()->whereKey($artworkId)->lockForUpdate()->first();
            if ($artwork === null) {
                throw ValidationException::withMessages([$errorKey => 'Choose a valid artwork for this card.']);
            }

            $card->artworks()->update(['is_primary' => false]);
            $artwork->fill(['is_primary' => true])->save();
            $card->forceFill([
                'image_path' => $artwork->path,
                'image_thumb_path' => $artwork->thumb_path,
                'image_source_url' => $artwork->source_url,
            ])->save();

            return $artwork;
        });
    }

    public function recordManual(Card $card, ?string $sourceUrl, string $path, string $thumbPath): CardArtwork
    {
        $sourceUrl = $sourceUrl === null ? null : trim($sourceUrl);
        if ($sourceUrl === '') {
            $sourceUrl = null;
        }

        return DB::transaction(function () use ($card, $sourceUrl, $path, $thumbPath): CardArtwork {
            $maxSortOrder = $card->artworks()->max('sort_order');
            $sortOrder = $maxSortOrder === null ? 0 : ((int) $maxSortOrder) + 1;
            $card->artworks()->update(['is_primary' => false]);
            $artwork = $card->artworks()->create([
                'provider_artwork_id' => null,
                'source_url' => $sourceUrl,
                'path' => $path,
                'thumb_path' => $thumbPath,
                'is_primary' => true,
                'sort_order' => $sortOrder,
            ]);

            $card->forceFill([
                'image_path' => $path,
                'image_thumb_path' => $thumbPath,
                'image_source_url' => $sourceUrl,
            ])->save();

            return $artwork;
        });
    }

    /**
     * @param  list<array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string|null}>  $artworks
     * @return array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string|null}
     */
    private function resolveSelectedArtwork(
        Card $card,
        array $artworks,
        ?string $selectedKey,
        bool $preserveExistingPrimary,
        string $errorKey,
    ): array {
        if ($selectedKey !== null && trim($selectedKey) !== '') {
            $selected = $this->findArtwork($artworks, $selectedKey);
            if ($selected === null) {
                throw ValidationException::withMessages([$errorKey => 'Choose a valid artwork for this card.']);
            }

            return $selected;
        }

        if ($preserveExistingPrimary) {
            $resolvedKey = $this->defaultKey($card, $artworks);
            $selected = $this->findArtwork($artworks, $resolvedKey);
            if ($selected !== null) {
                return $selected;
            }
        }

        return $artworks[0];
    }

    /**
     * @param  array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string|null}  $artwork
     */
    private function matchesExisting(CardArtwork $existing, array $artwork): bool
    {
        if ($existing->provider_artwork_id !== null && $artwork['provider_artwork_id'] !== null) {
            return (int) $existing->provider_artwork_id === (int) $artwork['provider_artwork_id'];
        }

        return $existing->source_url !== null
            && trim($existing->source_url) !== ''
            && trim($existing->source_url) === $artwork['source_url'];
    }

    /**
     * @param  EloquentCollection<int, CardArtwork>  $existing
     * @param  array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string|null}  $artwork
     */
    private function matchExisting(EloquentCollection $existing, array $artwork): ?CardArtwork
    {
        if ($artwork['provider_artwork_id'] !== null) {
            return $existing->first(
                fn (CardArtwork $row): bool => $row->provider_artwork_id !== null
                    && (int) $row->provider_artwork_id === (int) $artwork['provider_artwork_id'],
            );
        }

        return $existing->first(
            fn (CardArtwork $row): bool => $row->provider_artwork_id === null
                && $row->source_url === $artwork['source_url'],
        );
    }

    private function providerArtworkId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return is_int($id) ? $id : null;
    }

    private function artworkKey(?int $providerArtworkId, string $url): string
    {
        $hash = substr(hash('sha256', $url), 0, 12);

        return $providerArtworkId === null
            ? 'art-url-'.$hash
            : 'art-'.$providerArtworkId.'-'.$hash;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function downloadImage(string $url, string $directory, string $errorKey): array
    {
        $url = trim($url);
        $parts = parse_url($url);
        if (
            strlen($url) > 2048
            || ! is_array($parts)
            || ($parts['scheme'] ?? '') !== 'https'
            || ($parts['host'] ?? '') !== 'images.ygoprodeck.com'
            || ! str_starts_with((string) ($parts['path'] ?? ''), '/images/cards/')
        ) {
            throw ValidationException::withMessages([$errorKey => 'The selected card image URL is not allowed.']);
        }

        $existing = $this->existingImage($directory);
        if ($existing !== null) {
            return $existing;
        }

        $temporary = tempnam(sys_get_temp_dir(), 'ygoprodeck_');
        if (! is_string($temporary)) {
            throw new RuntimeException('The card image could not be staged.');
        }
        try {
            $response = Http::connectTimeout(3)->timeout(12)->withOptions(['allow_redirects' => false, 'sink' => $temporary])->get($url);
            $size = is_file($temporary) ? filesize($temporary) : false;
            if (! $response->successful() || $size === false || $size === 0 || $size > 5_000_000) {
                throw new RuntimeException('The card image could not be downloaded safely.');
            }
            $mime = mime_content_type($temporary);
            if (! is_string($mime) || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw new RuntimeException('The provider returned an unsupported card image.');
            }
            $upload = new UploadedFile($temporary, 'ygoprodeck-card.jpg', $mime, null, true);
            $processed = $this->images->storeUploadedImage($upload, $directory, ['max_bytes' => 5_000_000]);

            return [$processed->path, $processed->thumbPath];
        } finally {
            @unlink($temporary);
        }
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function existingImage(string $directory): ?array
    {
        $disk = Storage::disk('public');
        $existing = collect($disk->files($directory))->first(
            fn (string $file): bool => str_ends_with($file, '.webp') && ! str_ends_with($file, '-thumb.webp'),
        );
        if (! is_string($existing)) {
            return null;
        }

        $thumb = preg_replace('/\.webp$/', '-thumb.webp', $existing);

        return [$existing, is_string($thumb) && $disk->exists($thumb) ? $thumb : $existing];
    }
}
