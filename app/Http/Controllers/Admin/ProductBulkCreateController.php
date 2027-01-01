<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\BulkCreateProducts;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductBulkCreateRequest;
use App\Models\Language;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProductBulkCreateController extends Controller
{
    public function create(): InertiaResponse
    {
        return Inertia::render('admin/products/bulk-create', [
            'statuses' => ProductStatus::options(),
            'languages' => Language::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'code']),
            'defaultStatus' => ProductStatus::Draft->value,
        ]);
    }

    public function store(ProductBulkCreateRequest $request, BulkCreateProducts $bulk): RedirectResponse
    {
        $result = $bulk->handle($request->validated()['rows'], $request->user());

        $count = count($result['created']);

        if ($count > 0) {
            $message = $count.' product'.($count > 1 ? 's' : '').' created.';
        } else {
            $message = 'No products were created.';
        }

        return to_route('admin.products.index')->with('success', $message);
    }
}
