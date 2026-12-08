<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // first admin. CHANGE THE PASSWORD after you log in.
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'admin',
                'password' => 'ChangeMe123',   // hashed automatically by the User model cast
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }
}
