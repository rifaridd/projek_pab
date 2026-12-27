<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Customer / Guest
        User::updateOrCreate(
            ['email' => 'guest@lumiere.com'],
            [
                'nama' => 'Lumiere Guest',
                'no_hp' => '081234567890',
                'password' => Hash::make('password'),
                'role' => 'customer',
            ]
        );

        // Akun Admin / Kitchen
        User::updateOrCreate(
            ['email' => 'admin@lumiere.com'],
            [
                'nama' => 'Admin Kitchen',
                'no_hp' => '081299998888',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );
    }
}