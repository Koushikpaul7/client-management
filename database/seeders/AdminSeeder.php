<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Seed the application's administrator account.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@emmclients.com'],
            [
                'name' => 'Super Admin',
                'password' => 'SuperAdmin123!',
                'role' => 'super_admin',
                'status' => 'active',
            ],
        );
    }
}
