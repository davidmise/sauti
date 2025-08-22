<?php
require_once __DIR__ . '/bootstrap/app.php';

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

echo "=== SAUTI YETU ADMIN CREDENTIAL FIX ===\n\n";

try {
    // Test database connection
    $connection = DB::connection('mysql');
    echo "✓ Database connection successful\n";

    // Clear existing admin users
    $deleted = DB::table('admin_users')
        ->whereIn('email', ['admin@sautiyetu.org', 'test@admin.com'])
        ->delete();
    echo "✓ Deleted {$deleted} existing admin users\n";

    // Create new admin users with proper password hashing
    $adminHash = Hash::make('admin123');
    $testHash = Hash::make('password123');

    $adminId = DB::table('admin_users')->insertGetId([
        'email' => 'admin@sautiyetu.org',
        'username' => 'admin',
        'password_hash' => $adminHash,
        'first_name' => 'Admin',
        'last_name' => 'User',
        'status' => 'active',
        'login_count' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $testId = DB::table('admin_users')->insertGetId([
        'email' => 'test@admin.com',
        'username' => 'testadmin',
        'password_hash' => $testHash,
        'first_name' => 'Test',
        'last_name' => 'Admin',
        'status' => 'active',
        'login_count' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    echo "✓ Created admin user (ID: {$adminId})\n";
    echo "✓ Created test admin user (ID: {$testId})\n";

    // Verify password hashing
    $adminCheck = Hash::check('admin123', $adminHash);
    $testCheck = Hash::check('password123', $testHash);

    echo "✓ Admin password verification: " . ($adminCheck ? "PASS" : "FAIL") . "\n";
    echo "✓ Test password verification: " . ($testCheck ? "PASS" : "FAIL") . "\n";

    // Show all admin users in database
    $users = DB::table('admin_users')->select('id', 'email', 'username', 'status')->get();
    echo "\n=== ALL ADMIN USERS ===\n";
    foreach ($users as $user) {
        echo "ID: {$user->id}, Email: {$user->email}, Username: {$user->username}, Status: {$user->status}\n";
    }

    echo "\n=== CREDENTIALS READY ===\n";
    echo "Primary Admin:\n";
    echo "  Email: admin@sautiyetu.org\n";
    echo "  Password: admin123\n\n";
    echo "Backup Admin:\n";
    echo "  Email: test@admin.com\n";
    echo "  Password: password123\n\n";
    echo "You can now login with either set of credentials!\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
?>
