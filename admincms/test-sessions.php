<?php

require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing Sessions Table Fix ===\n\n";

// Test 1: Check if sessions table exists
try {
    $result = \DB::select('SHOW TABLES LIKE "sessions"');
    if (count($result) > 0) {
        echo "✅ Sessions table exists\n";

        // Check table structure
        $columns = \DB::select('SHOW COLUMNS FROM sessions');
        echo "   Columns: ";
        foreach($columns as $column) {
            echo $column->Field . " ";
        }
        echo "\n";
    } else {
        echo "❌ Sessions table does not exist\n";
    }
} catch (Exception $e) {
    echo "❌ Error checking sessions table: " . $e->getMessage() . "\n";
}

// Test 2: Test session storage
echo "\n2. Testing Session Functionality:\n";
try {
    // Start a session
    session_start();
    $_SESSION['test'] = 'session_working';

    if (isset($_SESSION['test'])) {
        echo "✅ PHP sessions working\n";
    } else {
        echo "❌ PHP sessions not working\n";
    }

    session_destroy();
} catch (Exception $e) {
    echo "❌ Session error: " . $e->getMessage() . "\n";
}

// Test 3: Test authentication without sessions (just password check)
echo "\n3. Testing Authentication (Password Only):\n";
try {
    $admin = \App\Models\AdminUser::where('email', 'admin@sautiyetu.org')->first();

    if ($admin && \Hash::check('admin123', $admin->password_hash)) {
        echo "✅ Authentication credentials valid\n";
        echo "   User: {$admin->first_name} {$admin->last_name}\n";
        echo "   Email: {$admin->email}\n";
        echo "   Status: {$admin->status}\n";
    } else {
        echo "❌ Authentication failed\n";
    }
} catch (Exception $e) {
    echo "❌ Auth error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
echo "Server ready at: http://127.0.0.1:8001\n";
echo "Test page: http://127.0.0.1:8001/test-api.html\n";
