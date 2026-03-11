<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@betalent.tech',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'role' => \App\Enums\UserRole::ADMIN->value,
        ]);

        \App\Models\Gateway::create([
            'name' => 'Gateway 1',
            'is_active' => true,
            'priority' => 1,
        ]);

        \App\Models\Gateway::create([
            'name' => 'Gateway 2',
            'is_active' => true,
            'priority' => 2,
        ]);

        \App\Models\Product::create([
            'name' => 'Test Product',
            'amount' => 5000,
        ]);

        \App\Models\Product::create([
            'name' => 'Premium Product',
            'amount' => 10000,
        ]);
    }
}
