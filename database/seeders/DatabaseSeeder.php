<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@school.test'],
            [
                'name' => 'School Admin',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'teacher@school.test'],
            [
                'name' => 'Sample Teacher',
                'role' => User::ROLE_TEACHER,
                'is_active' => true,
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );
    }
}
