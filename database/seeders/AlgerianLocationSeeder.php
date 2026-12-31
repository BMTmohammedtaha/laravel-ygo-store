<?php

namespace Database\Seeders;

use App\Models\Baladiya;
use App\Models\Wilaya;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AlgerianLocationSeeder extends Seeder
{
    public function run(): void
    {
        $path = __DIR__.'/data/algeria-wilayas-2026.json';
        $wilayas = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        if (count($wilayas) !== 69) {
            throw new RuntimeException('Algeria location data must contain exactly 69 wilayas.');
        }

        DB::transaction(function () use ($wilayas): void {
            foreach ($wilayas as $row) {
                $wilaya = Wilaya::query()->updateOrCreate(
                    ['code' => $row['code']],
                    ['name_fr' => $row['name_fr']],
                );

                foreach ($row['baladiyas'] as $baladiya) {
                    Baladiya::query()->updateOrCreate(
                        ['code' => $baladiya['code']],
                        [
                            'wilaya_id' => $wilaya->id,
                            'name_fr' => $baladiya['name_fr'],
                            'name_ar' => $baladiya['name_ar'],
                        ],
                    );
                }
            }

            if (Wilaya::query()->count() !== 69 || Baladiya::query()->count() !== 1541) {
                throw new RuntimeException('Algeria location data must contain 69 wilayas and 1,541 baladiyas.');
            }
        });
    }
}
