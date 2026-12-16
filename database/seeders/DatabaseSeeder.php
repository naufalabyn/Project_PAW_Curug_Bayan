<?php

namespace Database\Seeders;

use App\Models\FoodCategory;
use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        WebsiteSetting::firstOrCreate(['id' => 1], ['operating_status' => 'unknown']);
        foreach (['Makanan', 'Minuman'] as $name) {
            FoodCategory::firstOrCreate(['name' => $name]);
        }
    }
}
