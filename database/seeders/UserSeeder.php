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
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin Urban Space',
                'password' => Hash::make('AdminUrban#2026'),
                'role' => 'staff',
                'phone' => '081234567890',
                'points' => 0,
            ]
        );

        User::updateOrCreate(
            ['email' => 'customer@urbanspace.test'],
            [
                'name' => 'Demo Customer Urban Space',
                'password' => Hash::make('Customer12345!'),
                'role' => 'customer',
                'phone' => '081234567891',
                'points' => 0,
            ]
        );
    }
}
