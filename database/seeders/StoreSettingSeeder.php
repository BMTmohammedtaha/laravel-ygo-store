<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use App\Services\Content\StoreSettingService;
use Illuminate\Database\Seeder;

class StoreSettingSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(StoreSettingService::class);

        foreach ($service->defaults() as $key => $definition) {
            StoreSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => StoreSettingService::encodeValue($definition['value'], $definition['type']),
                    'type' => $definition['type'],
                    'group' => $definition['group'],
                ],
            );
        }

        $service->flush();
    }
}
