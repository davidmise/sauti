<?php
require_once __DIR__ . '/bootstrap/app.php';

use App\Models\AdminUser;
use Illuminate\Support\Facades\Hash;

echo "Creating new admin user...\n";

// Delete existing admin user if exists
AdminUser::where('email', 'admin@sautiyetu.org')->delete();

// Create new admin user with known credentials
$admin = AdminUser::create([
    'email' => 'admin@sautiyetu.org',
    'username' => 'admin',
    'password_hash' => Hash::make('admin123'),
    'first_name' => 'Admin',
    'last_name' => 'User',
    'status' => 'active',
    'role' => 'super_admin'
]);

echo "Admin user created successfully!\n";
echo "Email: admin@sautiyetu.org\n";
echo "Password: admin123\n";
echo "ID: " . $admin->id . "\n";

// Test the password
$testResult = Hash::check('admin123', $admin->password_hash);
echo "Password verification test: " . ($testResult ? "PASS" : "FAIL") . "\n";

// Also create a backup admin
AdminUser::where('email', 'test@admin.com')->delete();
$testAdmin = AdminUser::create([
    'email' => 'test@admin.com',
    'username' => 'testadmin',
    'password_hash' => Hash::make('password123'),
    'first_name' => 'Test',
    'last_name' => 'Admin',
    'status' => 'active',
    'role' => 'super_admin'
]);

echo "\nBackup admin created:\n";
echo "Email: test@admin.com\n";
echo "Password: password123\n";
echo "ID: " . $testAdmin->id . "\n";

echo "\nBoth admins are ready to use!\n";
?>
