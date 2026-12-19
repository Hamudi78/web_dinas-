<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@dintrindag.go.id'],
            [
                'name' => 'Administrator',
                'password' => 'admin123',
                'email_verified_at' => now(),
                'role' => UserRole::Admin,
            ]
        );

        $this->call(UserSeeder::class);
        $this->call(RkaSeeder::class);
    }
}
