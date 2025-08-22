<?php

require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== CREATING ADMIN USERS ===\n\n";

try {
    // Clear existing users first
    $deleted = \App\Models\AdminUser::whereIn('email', ['admin@sautiyetu.org', 'test@admin.com'])->delete();
    echo "Deleted {$deleted} existing admin users.\n\n";

    // Create primary admin
    echo "Creating primary admin...\n";
    $admin = new \App\Models\AdminUser();
    $admin->email = 'admin@sautiyetu.org';
    $admin->username = 'admin';
    $admin->password_hash = \Hash::make('admin123');
    $admin->first_name = 'Admin';
    $admin->last_name = 'User';
    $admin->status = 'active';
    $admin->login_count = 0;
    $admin->save();

    echo "✅ Primary admin created (ID: {$admin->id})\n";
    echo "   Email: admin@sautiyetu.org\n";
    echo "   Password: admin123\n";

    // Test the password immediately
    $test1 = \Hash::check('admin123', $admin->password_hash);
    echo "   Password test: " . ($test1 ? "✅ PASS" : "❌ FAIL") . "\n\n";

    // Create backup admin
    echo "Creating backup admin...\n";
    $backup = new \App\Models\AdminUser();
    $backup->email = 'test@admin.com';
    $backup->username = 'testadmin';
    $backup->password_hash = \Hash::make('password123');
    $backup->first_name = 'Test';
    $backup->last_name = 'Admin';
    $backup->status = 'active';
    $backup->login_count = 0;
    $backup->save();

    echo "✅ Backup admin created (ID: {$backup->id})\n";
    echo "   Email: test@admin.com\n";
    echo "   Password: password123\n";

    // Test the password immediately
    $test2 = \Hash::check('password123', $backup->password_hash);
    echo "   Password test: " . ($test2 ? "✅ PASS" : "❌ FAIL") . "\n\n";

    // Verify all users
    $allUsers = \App\Models\AdminUser::all();
    echo "=== VERIFICATION ===\n";
    echo "Total users in database: " . $allUsers->count() . "\n\n";

    foreach ($allUsers as $user) {
        echo "ID: {$user->id} | Email: {$user->email} | Status: {$user->status}\n";
    }

    echo "\n🎉 ADMIN USERS CREATED SUCCESSFULLY! 🎉\n";
    echo "\nYou can now login with:\n";
    echo "- admin@sautiyetu.org / admin123\n";
    echo "- test@admin.com / password123\n\n";

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "=== COMPLETE ===\n";
