<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);

        foreach (['pengunjung' => 'Pengunjung Demo', 'loket' => 'Petugas Loket', 'manajer' => 'Manajer Administrasi'] as $role => $name) {
            $email = $role.'@curugbayan.test';
            if (! User::where('email', $email)->exists()) {
                $user = new User(['email' => $email, 'name' => $name, 'password' => 'Bayan-Demo!2026']);
                $user->role = $role;
                $user->save();
            }
        }
    }
}