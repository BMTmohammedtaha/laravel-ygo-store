<?php

namespace App\Jobs;

use App\Models\Import;
use App\Services\ActivityLogger;
use App\Services\Cards\CardImportService;
use App\Services\Cards\CsvCardImportSource;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportCardsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $importId) {}

    public function handle(CsvCardImportSource $source, CardImportService $service): void
    {
        $import = Import::query()->findOrFail($this->importId);
        $import->update(['status' => 'processing', 'started_at' => now()]);
        try {
            $path = $import->stored_path === null ? null : Storage::disk('local')->path($import->stored_path);
            if ($path === null || ! is_file($path)) {
                throw new \RuntimeException('Uploaded import file is missing.');
            }
            $service->import($source->rows($path), $import);
        } catch (Throwable $exception) {
            $import->update(['status' => 'failed', 'completed_at' => now(), 'errors' => [['row' => 0, 'message' => mb_substr($exception->getMessage(), 0, 300)]]]);
        }
        app(ActivityLogger::class)->log('card.imported', 'Card import completed', $import, ['status' => $import->fresh()?->status]);
    }
}
