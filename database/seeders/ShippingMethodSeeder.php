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
                'name'       => 'Free shipping', 'code' => 'free-shipping', 'description' => 'Free delivery to eligible wilayas.',
                'rate_cents' => 0, 'free_over_cents'    => null, 'is_active'              => true, 'sort_order' => 0,
            ],
            [
                'name'            => 'ZR Express Home Delivery',
                'code'            => 'zr-express',
                'description'     => 'Live DZD shipping rate from ZR Express.',
                'rate_cents'      => 0,
                'free_over_cents' => null,
                'is_active'       => true,
                'sort_order'      => 3,
            ],
        ];

        foreach ($methods as $method) {
            ShippingMethod::query()->updateOrCreate(['code' => $method['code']], $method);
        }
    }
}
