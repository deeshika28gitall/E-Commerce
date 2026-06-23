<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Seed the foundation admin account.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@aaranya.test'],
            [
                'name' => 'Aaranya Admin',
                'first_name' => 'Aaranya',
                'last_name' => 'Admin',
                'mobile' => '9876543299',
                'is_admin' => true,
                'password' => Hash::make('Admin@12345'),
            ]
        );
    }
}
