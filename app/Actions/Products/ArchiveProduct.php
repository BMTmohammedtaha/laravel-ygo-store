<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Services\ActivityLogger;

class ArchiveProduct
{
    public function handle(Product $product): void
    {
        $product->delete();
        app(ActivityLogger::class)->log('product.archived', 'Product archived', $product, ['sku' => $product->sku]);
    }
}
