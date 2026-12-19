<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            [
                'email' => 'bendahara@dintrindag.go.id',
                'name' => 'Bendahara Keuangan',
                'password' => 'bendahara123',
                'role' => UserRole::Bendahara,
            ],
            [
                'email' => 'kepaladinas@dintrindag.go.id',
                'name' => 'Kepala Dinas',
                'password' => 'kepaladinas123',
                'role' => UserRole::KepalaDinas,
            ],
        ];

        foreach ($akun as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => $data['password'],
                    'email_verified_at' => now(),
                    'role' => $data['role'],
                ]
            );
        }
    }
}
