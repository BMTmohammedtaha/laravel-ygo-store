<?php

namespace Database\Seeders;

use App\Models\ShippingMethod;
use Illuminate\Database\Seeder;

class ShippingMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            [
                'name' => 'Free shipping', 'code' => 'free-shipping', 'description' => 'Free delivery to eligible wilayas.',
                'rate_cents' => 0, 'free_over_cents' => null, 'is_active' => true, 'sort_order' => 0,
            ],
            [
                'name' => 'Standard Shipping',
                'code' => 'standard',
                'description' => 'Tracked delivery within 5–8 business days.',
                'rate_cents' => 599,
                'free_over_cents' => 7500,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Express Shipping',
                'code' => 'express',
                'description' => 'Priority tracked delivery within 2–3 business days.',
                'rate_cents' => 1499,
                'free_over_cents' => null,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'ZR Express Home Delivery',
                'code' => 'zr-express',
                'description' => 'Live DZD shipping rate from ZR Express.',
                'rate_cents' => 0,
                'free_over_cents' => null,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($methods as $method) {
            ShippingMethod::query()->updateOrCreate(['code' => $method['code']], $method);
        }
    }
}
