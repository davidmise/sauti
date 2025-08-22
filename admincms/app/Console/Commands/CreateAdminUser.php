<?php

namespace App\Console\Commands;

use App\Models\AdminUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create admin users with default credentials';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Creating admin users...');

        // Clear existing admin users
        $deleted = AdminUser::whereIn('email', ['admin@sautiyetu.org', 'test@admin.com'])->delete();
        $this->info("Deleted {$deleted} existing admin users.");

        // Create primary admin
        $admin = AdminUser::create([
            'email' => 'admin@sautiyetu.org',
            'username' => 'admin',
            'password_hash' => Hash::make('admin123'),
            'first_name' => 'Admin',
            'last_name' => 'User',
            'status' => 'active',
            'login_count' => 0,
        ]);

        // Create backup admin
        $backup = AdminUser::create([
            'email' => 'test@admin.com',
            'username' => 'testadmin',
            'password_hash' => Hash::make('password123'),
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'status' => 'active',
            'login_count' => 0,
        ]);

        $this->info('✓ Admin users created successfully!');
        $this->line('');
        $this->line('=== CREDENTIALS ===');
        $this->line('Primary Admin:');
        $this->line('  Email: admin@sautiyetu.org');
        $this->line('  Password: admin123');
        $this->line('');
        $this->line('Backup Admin:');
        $this->line('  Email: test@admin.com');
        $this->line('  Password: password123');
        $this->line('');

        // Test password hashing
        $test1 = Hash::check('admin123', $admin->password_hash);
        $test2 = Hash::check('password123', $backup->password_hash);

        $this->info('Password hash verification:');
        $this->line("  Primary: " . ($test1 ? '✓ PASS' : '✗ FAIL'));
        $this->line("  Backup: " . ($test2 ? '✓ PASS' : '✗ FAIL'));

        return 0;
    }
}
