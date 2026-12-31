<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Services\ActivityLogger;

class RestoreProduct
{
    public function handle(Product $product): void
    {
        $product->restore();
        app(ActivityLogger::class)->log('product.restored', 'Product restored', $product, ['sku' => $product->sku]);
    }
}
