<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'cajero@fastpos.local'],
            [
                'name' => 'Cajero Principal',
                'role' => 'cajero',
                'password' => Hash::make('password'),
                'pin_hash' => Hash::make('2222'),
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'cocina@fastpos.local'],
            [
                'name' => 'Cocina',
                'role' => 'cocina',
                'password' => Hash::make('password'),
                'pin_hash' => Hash::make('4444'),
                'is_active' => true,
            ]
        );

        $this->call(FastFoodSeeder::class);
    }
}
