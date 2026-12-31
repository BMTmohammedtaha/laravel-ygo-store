<?php

namespace App\Jobs;

use App\Actions\Products\CreateProduct;
use App\Actions\Products\UpdateProduct;
use App\Enums\InventoryMovementType;
use App\Enums\ProductType;
use App\Models\Import;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\Inventory\InventoryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportProductsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $importId) {}

    public function handle(CreateProduct $create, UpdateProduct $update, InventoryService $inventory): void
    {
        $import = Import::query()->findOrFail($this->importId);
        $import->update(['status' => 'processing', 'started_at' => now()]);
        $path = $import->stored_path;
        $stream = $path === null ? false : Storage::disk('local')->readStream($path);
        if (! is_resource($stream)) {
            $import->update(['status' => 'failed', 'completed_at' => now(), 'errors' => [['row' => 0, 'message' => 'The uploaded CSV could not be read.']]]);

            return;
        }

        $header = fgetcsv($stream, null, ',', '"', '');
        if (! is_array($header)) {
            fclose($stream);
            $import->update(['status' => 'failed', 'completed_at' => now(), 'errors' => [['row' => 1, 'message' => 'The CSV header is missing.']]]);

            return;
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $errors = [];
        $processed = 0;
        $imported = 0;
        $line = 1;
        $user = $import->user;
        if ($user === null) {
            throw new \RuntimeException('The product import owner is unavailable.');
        }

        try {
            while (($values = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $line++;
                if ($values === [null]) {
                    continue;
                }
                $processed++;
                if (count($values) > count($header)) {
                    $errors[] = ['row' => $line, 'message' => 'The CSV row has more values than its header.'];

                    continue;
                }
                $row = array_combine($header, array_pad($values, count($header), null));
                try {
                    $data = $this->mapRow($row);
                    $existingQuery = Product::query()->where('sku', $data['sku']);
                    if (! $user->isAdmin()) {
                        $existingQuery->where('owner_id', $user->id);
                    }
                    $existing = $existingQuery->first();
                    if ($existing !== null) {
                        if ($existing->type !== ProductType::from($data['type'])) {
                            throw new \InvalidArgumentException('Product type cannot be changed for an existing SKU.');
                        }
                        $desiredStock = (int) ($row['stock'] ?? $existing->stock_quantity);
                        unset($data['initial_stock']);
                        $update->handle($existing, $data);
                        $delta = $desiredStock - $existing->stock_quantity;
                        if ($delta !== 0) {
                            $inventory->adjust($existing, $delta, InventoryMovementType::Import, 'CSV import', $import, $user);
                        }
                    } else {
                        $data['owner_id'] = $user->isAdmin() ? null : $user->id;
                        $create->handle($data, $user);
                    }
                    $imported++;
                } catch (Throwable $exception) {
                    $errors[] = ['row' => $line, 'message' => mb_substr($exception->getMessage(), 0, 300)];
                }
            }
        } finally {
            fclose($stream);
        }

        $import->update([
            'status' => 'completed', 'total_rows' => $processed, 'processed_rows' => $processed,
            'imported_rows' => $imported, 'failed_rows' => $processed - $imported,
            'errors' => array_slice($errors, 0, 200), 'completed_at' => now(),
        ]);
        app(ActivityLogger::class)->log('product.imported', 'Product CSV import completed', $import, ['imported_rows' => $imported, 'failed_rows' => $processed - $imported]);
    }

    /**
     * @param  array<string, string|null>  $row
     * @return array<string, mixed>
     */
    private function mapRow(array $row): array
    {
        $type = ProductType::tryFrom((string) ($row['type'] ?? ''));
        if ($type === null) {
            throw new \InvalidArgumentException('Unknown product type.');
        }
        $price = $this->cents($row['price'] ?? null);
        if ($price === null || trim((string) ($row['sku'] ?? '')) === '' || trim((string) ($row['name'] ?? '')) === '') {
            throw new \InvalidArgumentException('SKU, name and a valid price are required.');
        }
        $detail = match ($type) {
            ProductType::Single => ['card_printing_id' => (int) ($row['detail_card_printing_id'] ?? 0), 'condition_id' => (int) ($row['detail_condition_id'] ?? 0)],
            ProductType::Deck => ['format' => $row['detail_format'] ?? null],
            ProductType::Set => ['card_set_id' => (int) ($row['detail_card_set_id'] ?? 0), 'includes_full_set' => filter_var($row['detail_includes_full_set'] ?? true, FILTER_VALIDATE_BOOL), 'notes' => $row['detail_notes'] ?? null],
            ProductType::Sealed => ['card_set_id' => ($row['detail_card_set_id'] ?? '') === '' ? null : (int) $row['detail_card_set_id'], 'sealed_type' => $row['detail_sealed_type'] ?? '', 'language_id' => (int) ($row['detail_language_id'] ?? 0), 'edition' => $row['detail_edition'] ?? '', 'release_date' => $row['detail_release_date'] ?: null, 'manufacturer' => $row['detail_manufacturer'] ?? null],
            ProductType::Lot => ['card_count' => ($row['detail_card_count'] ?? '') === '' ? null : (int) $row['detail_card_count'], 'composition_description' => $row['detail_composition_description'] ?? null, 'condition_id' => ($row['detail_condition_id'] ?? '') === '' ? null : (int) $row['detail_condition_id'], 'language_id' => ($row['detail_language_id'] ?? '') === '' ? null : (int) $row['detail_language_id']],
            ProductType::Accessory => ['accessory_type' => $row['detail_accessory_type'] ?? '', 'brand' => $row['detail_brand'] ?? null, 'model' => $row['detail_model'] ?? null, 'color' => $row['detail_color'] ?? null, 'dimensions' => $row['detail_dimensions'] ?? null],
        };
        $data = [
            'type' => $type->value, 'name' => $row['name'], 'sku' => strtoupper(trim((string) $row['sku'])),
            'slug' => $row['slug'] ?: null, 'short_description' => $row['short_description'] ?: null,
            'description' => $row['description'] ?: null, 'price_cents' => $price,
            'original_price_cents' => $this->cents($row['original_price'] ?? null),
            'low_stock_threshold' => ($row['low_stock_threshold'] ?? '') === '' ? null : (int) $row['low_stock_threshold'],
            'status' => $row['status'] ?: 'draft', 'is_featured' => filter_var($row['is_featured'] ?? false, FILTER_VALIDATE_BOOL),
            'weight_grams' => ($row['weight_grams'] ?? '') === '' ? null : number_format((float) $row['weight_grams'], 2, '.', ''),
            'meta_title' => $row['meta_title'] ?: null, 'meta_description' => $row['meta_description'] ?: null,
            'detail' => $detail, 'initial_stock' => max(0, (int) ($row['stock'] ?? 0)),
            'deck_cards' => $this->jsonRows($row['deck_cards'] ?? null), 'lot_items' => $this->jsonRows($row['lot_items'] ?? null),
        ];
        if (($row['category_id'] ?? '') !== '') {
            $data['category_id'] = (int) $row['category_id'];
        }

        return $data;
    }

    /** @return array<int, array<string, mixed>> */
    private function jsonRows(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }
        $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($decoded)) {
            throw new \InvalidArgumentException('Composition must be a JSON array.');
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    private function cents(?string $value): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        if (preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', trim($value)) !== 1) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', trim($value), 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
