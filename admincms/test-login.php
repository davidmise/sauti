<?php

require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing Login Endpoint ===\n\n";

// Test direct password validation
$admin = \App\Models\AdminUser::where('email', 'admin@sautiyetu.org')->first();

if ($admin) {
    echo "1. Found admin user:\n";
    echo "   - Email: {$admin->email}\n";
    echo "   - Status: {$admin->status}\n";
    echo "   - Password hash exists: " . (!empty($admin->password_hash) ? 'Yes' : 'No') . "\n";

    $passwordCheck = \Hash::check('admin123', $admin->password_hash);
    echo "   - Password check: " . ($passwordCheck ? 'PASS' : 'FAIL') . "\n";
} else {
    echo "❌ Admin user not found!\n";
}

echo "\n2. Testing validation rules:\n";

// Test what the controller expects
$rules = [
    'email' => 'required|email',
    'password' => 'required|string',
];

$testData = [
    'email' => 'admin@sautiyetu.org',
    'password' => 'admin123'
];

$validator = \Validator::make($testData, $rules);

if ($validator->passes()) {
    echo "   - Validation: PASS\n";
    echo "   - Data: " . json_encode($testData) . "\n";
} else {
    echo "   - Validation: FAIL\n";
    echo "   - Errors: " . json_encode($validator->errors()) . "\n";
}

echo "\n=== Test Complete ===\n";
