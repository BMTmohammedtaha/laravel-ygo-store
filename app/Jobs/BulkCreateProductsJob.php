<?php

namespace App\Jobs;

use App\Actions\Products\BulkCreateProducts;
use App\Models\BulkProductBatch;
use App\Services\ActivityLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Validation\ValidationException;
use Throwable;

class BulkCreateProductsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public readonly int $batchId) {}

    public function handle(BulkCreateProducts $bulk, ActivityLogger $activity): void
    {
        $batch = BulkProductBatch::query()->findOrFail($this->batchId);
        $batch->update(['status' => BulkProductBatch::STATUS_PROCESSING, 'started_at' => now()]);

        $user = $batch->user;
        if ($user === null) {
            $this->fail($batch, $activity, ['general' => ['The batch owner account no longer exists.']], null);

            return;
        }

        try {
            $result = $bulk->handle($batch->rows, $user);
            $batch->update([
                'status' => BulkProductBatch::STATUS_COMPLETED,
                'created_rows' => count($result['created']),
                'failed_rows' => 0,
                'errors' => null,
                'created_products' => $result['created'],
                'completed_at' => now(),
            ]);
        } catch (ValidationException $exception) {
            $this->fail($batch, $activity, $exception->errors(), $user->id);
        } catch (Throwable $exception) {
            $this->fail($batch, $activity, ['general' => [$exception->getMessage()]], $user->id);
        }
    }

    /** @param array<string, mixed> $errors */
    private function fail(BulkProductBatch $batch, ActivityLogger $activity, array $errors, ?int $userId): void
    {
        $batch->update([
            'status' => BulkProductBatch::STATUS_FAILED,
            'created_rows' => 0,
            'failed_rows' => $batch->total_rows,
            'errors' => $errors,
            'created_products' => null,
            'completed_at' => now(),
        ]);

        $activity->log('product.bulk_create_failed', 'Bulk product creation failed', $batch, [
            'batch_id' => $batch->id,
            'user_id' => $userId,
            'error_keys' => array_keys($errors),
        ]);
    }
}
