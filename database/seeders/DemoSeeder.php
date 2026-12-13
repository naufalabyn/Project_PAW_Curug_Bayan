<?php

namespace Database\Seeders;

use App\Models\FoodCategory;
use App\Models\FoodProduct;
use App\Models\Stall;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);

        $this->call(DatabaseSeeder::class);
        foreach (['pengunjung' => 'Pengunjung Demo', 'loket' => 'Petugas Demo', 'manajer' => 'Manajer Demo'] as $role => $name) {
            $email = $role.'@curugbayan.test';
            if (! User::where('email', $email)->exists()) {
                $user = new User(['email' => $email, 'name' => $name, 'password' => 'Bayan-Demo!2026']);
                $user->role = $role;
                $user->save();
            }
        }

        TicketCategory::firstOrCreate(['name' => 'Reguler (Demo)'], ['price' => 15000]);
        TicketCategory::firstOrCreate(['name' => 'Anak (Demo)'], ['price' => 10000]);

        $stall = Stall::firstOrCreate(['name' => 'Warung Bayan (Demo)'], [
            'description' => 'Katalog contoh untuk menguji alur pemesanan.',
        ]);
        foreach ([
            ['Nasi goreng', 'Makanan', 18000],
            ['Teh hangat', 'Minuman', 6000],
        ] as [$name, $category, $price]) {
            FoodProduct::firstOrCreate(['stall_id' => $stall->id, 'name' => $name], [
                'food_category_id' => FoodCategory::where('name', $category)->firstOrFail()->id,
                'price' => $price,
            ]);
        }
    }
}