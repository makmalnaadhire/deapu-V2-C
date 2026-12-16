<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'peneliti@deapu.id'],
            [
                'name' => 'Peneliti Utama DEAPU',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_PENELITI,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'pengelola@deapu.id'],
            [
                'name' => 'Pengelola Portal IKN',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_PENGELOLA,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
