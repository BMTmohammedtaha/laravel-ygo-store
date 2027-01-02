<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductBulkCreateRequest;
use App\Jobs\BulkCreateProductsJob;
use App\Models\BulkProductBatch;
use App\Models\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProductBulkCreateController extends Controller
{
    public function create(Request $request): InertiaResponse
    {
        $batches = BulkProductBatch::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (BulkProductBatch $batch): array => [
                'id' => $batch->id,
                'status' => $batch->status,
                'total_rows' => $batch->total_rows,
                'created_rows' => $batch->created_rows,
                'failed_rows' => $batch->failed_rows,
                'errors' => $batch->errors ?? [],
                'created_products' => $batch->created_products ?? [],
                'created_at' => $batch->created_at?->toIso8601String(),
                'started_at' => $batch->started_at?->toIso8601String(),
                'completed_at' => $batch->completed_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('admin/products/bulk-create', [
            'statuses' => ProductStatus::options(),
            'languages' => Language::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'code']),
            'defaultStatus' => ProductStatus::Draft->value,
            'batches' => $batches,
        ]);
    }

    public function store(ProductBulkCreateRequest $request): RedirectResponse
    {
        $rows = array_values($request->validated()['rows']);

        $batch = BulkProductBatch::query()->create([
            'user_id' => $request->user()->id,
            'status' => BulkProductBatch::STATUS_PENDING,
            'rows' => $rows,
            'total_rows' => count($rows),
        ]);

        BulkCreateProductsJob::dispatch($batch->id);

        $count = count($rows);

        return to_route('admin.products.bulk_create')
            ->with('success', 'Bulk product creation queued for '.$count.' product'.($count > 1 ? 's' : '').'.');
    }
}
