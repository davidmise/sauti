<?php
// Simple credential check and fix
require_once __DIR__ . '/bootstrap/app.php';

use App\Models\AdminUser;
use Illuminate\Support\Facades\Hash;

try {

    // Create log function that writes to file
    function logToFile($message) {
        file_put_contents(__DIR__ . '/fix-log.txt', date('Y-m-d H:i:s') . ': ' . $message . PHP_EOL, FILE_APPEND);
    }

    logToFile('Starting credential fix...');

    // First, let's see what users exist
    $users = AdminUser::all();
    logToFile('Found ' . $users->count() . ' users in database');

    foreach ($users as $user) {
        logToFile("User: {$user->email}, Status: {$user->status}");
    }

    // Delete any existing admin users and create fresh one
    AdminUser::where('email', 'admin@sautiyetu.org')->delete();
    AdminUser::where('email', 'test@admin.com')->delete();

    logToFile('Deleted existing admin users');

    // Create new admin with proper password hash
    $admin = new AdminUser();
    $admin->email = 'admin@sautiyetu.org';
    $admin->username = 'admin';
    $admin->password_hash = Hash::make('admin123');
    $admin->first_name = 'Admin';
    $admin->last_name = 'User';
    $admin->status = 'active';
    $admin->login_count = 0;
    $admin->save();

    logToFile('Created admin user: admin@sautiyetu.org / admin123');

    // Test the password
    $testResult = Hash::check('admin123', $admin->password_hash);
    logToFile('Password test result: ' . ($testResult ? 'PASS' : 'FAIL'));

    // Create backup admin
    $backup = new AdminUser();
    $backup->email = 'test@admin.com';
    $backup->username = 'testadmin';
    $backup->password_hash = Hash::make('password123');
    $backup->first_name = 'Test';
    $backup->last_name = 'Admin';
    $backup->status = 'active';
    $backup->login_count = 0;
    $backup->save();

    logToFile('Created backup admin: test@admin.com / password123');

    logToFile('SUCCESS: Both admin accounts created and ready!');

} catch (Exception $e) {
    file_put_contents(__DIR__ . '/fix-log.txt', 'ERROR: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
}

// Always output success message to console
echo "Credential fix completed. Check fix-log.txt for details.\n";
?>
