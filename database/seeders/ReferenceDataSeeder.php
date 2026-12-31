<?php

namespace Database\Seeders;

use App\Models\Archetype;
use App\Models\CardCondition;
use App\Models\CardRarity;
use App\Models\Language;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Near Mint', 'NM'], ['Lightly Played', 'LP'], ['Moderately Played', 'MP'], ['Heavily Played', 'HP'], ['Damaged', 'DMG']] as $index => [$name, $abbreviation]) {
            CardCondition::query()->updateOrCreate(['abbreviation' => $abbreviation], [
                'name' => $name,
                'slug' => Str::slug($name),
                'sort_order' => $index + 1,
            ]);
        }

        $rarities = [
            ['Common', 'C'], ['Short Print', 'SP'], ['Super Short Print', 'SSP'], ['Rare', 'R'],
            ['Super Rare', 'SR'], ['Ultra Rare', 'UR'], ['Secret Rare', 'ScR'], ['Ultimate Rare', 'UtR'],
            ['Ghost Rare', 'GR'], ['Gold Rare', 'G'], ['Platinum Rare', 'P'], ["Collector's Rare", 'CR'],
            ['Prismatic Secret Rare', 'PScR'], ['Starlight Rare', 'StR'], ['Quarter Century Secret Rare', 'QCSR'],
        ];

        foreach ($rarities as $index => [$name, $abbreviation]) {
            CardRarity::query()->updateOrCreate(['name' => $name], [
                'slug' => Str::slug($name),
                'abbreviation' => $abbreviation,
                'sort_order' => $index + 1,
            ]);
        }

        foreach ([['en', 'English'], ['fr', 'French'], ['de', 'German'], ['it', 'Italian'], ['pt', 'Portuguese'], ['es', 'Spanish'], ['ja', 'Japanese'], ['ko', 'Korean']] as $index => [$code, $name]) {
            Language::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        }

        foreach (['Blue-Eyes', 'Dark Magician', 'Elemental HERO', 'Cyber Dragon', 'Blackwing', 'Sky Striker'] as $name) {
            Archetype::query()->updateOrCreate(['name' => $name], [
                'slug' => Str::slug($name),
                'description' => null,
            ]);
        }
    }
}
