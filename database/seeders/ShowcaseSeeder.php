<?php

namespace Database\Seeders;

use App\Models\FoodCategory;
use App\Models\FoodProduct;
use App\Models\Stall;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;

class ShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        // Pengaturan dasar website
        WebsiteSetting::firstOrCreate(
            ['id' => 1],
            ['operating_status' => 'unknown']
        );

        // Kategori makanan dan minuman
        $food = FoodCategory::firstOrCreate([
            'name' => 'Makanan',
        ]);

        $drink = FoodCategory::firstOrCreate([
            'name' => 'Minuman',
        ]);

        // Warung demonstrasi
        $stall = Stall::firstOrCreate(
            ['name' => 'Warung Bayan'],
            [
                'description' => 'Katalog makanan dan minuman Curug Bayan.',
                'active' => true,
            ]
        );

        // Produk demonstrasi
        FoodProduct::firstOrCreate(
            [
                'stall_id' => $stall->id,
                'name' => 'Nasi goreng',
            ],
            [
                'food_category_id' => $food->id,
                'description' => 'Menu makanan.',
                'price' => 18000,
                'active' => true,
            ]
        );

        FoodProduct::firstOrCreate(
            [
                'stall_id' => $stall->id,
                'name' => 'Teh hangat',
            ],
            [
                'food_category_id' => $drink->id,
                'description' => 'Menu minuman.',
                'price' => 6000,
                'active' => true,
            ]
        );

        $accounts = [
            'pengunjung' => [
                'name' => 'Pengunjung',
                'email' => 'pengunjung@curugbayan.test',
            ],
            'loket' => [
                'name' => 'Petugas Loket',
                'email' => 'loket@curugbayan.test',
            ],
            'manajer' => [
                'name' => 'Manajer Administrasi',
                'email' => 'manajer@curugbayan.test',
            ],
        ];

        foreach ($accounts as $role => $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'Bayan-Demo!2026',
                ]
            );

            $user->forceFill([
                'role' => $role,
            ])->save();
        }
    }
}
