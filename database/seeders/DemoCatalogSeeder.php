<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo catalog data may only be seeded in local or testing environments.');
        }

        $category = ProductCategory::query()->updateOrCreate(
            ['slug' => 'demo-card-products'],
            ['name' => 'Demo Card Products', 'description' => 'Sample catalog items for local development.', 'is_active' => true],
        );

        $products = [
            ['single', ProductType::Single, 'Demo Single Card'],
            ['deck', ProductType::Deck, 'Demo Deck'],
            ['set', ProductType::Set, 'Demo Card Set'],
            ['sealed', ProductType::Sealed, 'Demo Booster Box'],
            ['lot', ProductType::Lot, 'Demo Card Lot'],
            ['accessory', ProductType::Accessory, 'Demo Sleeves'],
        ];

        foreach ($products as [$sku, $type, $name]) {
            if (Product::query()->where('sku', 'DEMO-'.$sku)->exists()) {
                continue;
            }

            $factory = Product::factory()->state([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'sku' => 'DEMO-'.$sku,
                'price_cents' => 999,
                'stock_quantity' => 0,
            ]);
            $state = $type === ProductType::Set ? 'setProductSet' : $type->value;
            $factory->{$state}()->create();
        }
    }
}
