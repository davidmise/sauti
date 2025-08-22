<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing admin users
        AdminUser::whereIn('email', ['admin@sautiyetu.org', 'test@admin.com'])->delete();

        // Create primary admin
        AdminUser::create([
            'email' => 'admin@sautiyetu.org',
            'username' => 'admin',
            'password_hash' => Hash::make('admin123'),
            'first_name' => 'Admin',
            'last_name' => 'User',
            'status' => 'active',
            'login_count' => 0,
        ]);

        // Create backup admin
        AdminUser::create([
            'email' => 'test@admin.com',
            'username' => 'testadmin',
            'password_hash' => Hash::make('password123'),
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'status' => 'active',
            'login_count' => 0,
        ]);

        echo "Admin users created successfully!\n";
        echo "Primary: admin@sautiyetu.org / admin123\n";
        echo "Backup: test@admin.com / password123\n";
    }
}
