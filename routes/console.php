<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('bayan:staff {role : loket atau manajer} {email}', function (string $role, string $email) {
    $validator = Validator::make(
        ['role' => $role, 'email' => strtolower($email), 'name' => $this->ask('Nama lengkap'), 'password' => $this->secret('Kata sandi')],
        ['role' => 'required|in:loket,manajer', 'email' => 'required|email|max:254|unique:users',
            'name' => 'required|string|max:100', 'password' => ['required', 'max:72', Password::min(12)->letters()->numbers()]]
    );
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $data = $validator->validated();
    $user = new User($data);
    $user->role = $data['role'];
    $user->save();
    $this->info('Akun petugas berhasil dibuat.');

    return 0;
})->purpose('Buat akun loket atau manajer tanpa formulir publik');
