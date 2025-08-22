<?php
require_once __DIR__ . '/bootstrap/app.php';

use App\Models\AdminUser;
use Illuminate\Support\Facades\Hash;

// Get all admin users
$users = AdminUser::all();

$output = "=== ADMIN USERS DEBUG OUTPUT ===" . PHP_EOL;
$output .= "Found " . $users->count() . " admin users:" . PHP_EOL . PHP_EOL;

foreach ($users as $user) {
    $output .= "ID: " . $user->id . PHP_EOL;
    $output .= "Email: " . $user->email . PHP_EOL;
    $output .= "Username: " . $user->username . PHP_EOL;
    $output .= "Password Hash: " . $user->password_hash . PHP_EOL;
    $output .= "Status: " . $user->status . PHP_EOL;
    $output .= "Created: " . $user->created_at . PHP_EOL;

    // Test common passwords
    $passwords = ['admin123', 'password', '123456', 'admin', 'sautiyetu'];
    $output .= "Password Tests:" . PHP_EOL;
    foreach ($passwords as $pass) {
        $result = Hash::check($pass, $user->password_hash);
        $output .= "  - '{$pass}': " . ($result ? "✓ MATCH" : "✗ no match") . PHP_EOL;
    }

    $output .= "---" . PHP_EOL . PHP_EOL;
}

// Also test creating a new password hash
$output .= "=== HASH TESTING ===" . PHP_EOL;
$testHash = Hash::make('admin123');
$output .= "New hash for 'admin123': " . $testHash . PHP_EOL;
$output .= "Verification test: " . (Hash::check('admin123', $testHash) ? "✓ WORKS" : "✗ FAILED") . PHP_EOL;

// Write to file
file_put_contents(__DIR__ . '/debug-output.txt', $output);

echo "Debug output written to debug-output.txt" . PHP_EOL;
echo "Found " . $users->count() . " admin users" . PHP_EOL;

// Also output directly
echo $output;
?>
