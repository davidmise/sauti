<?php

require_once __DIR__ . '/vendor/autoload.php';

// Bootstrap Laravel application
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\AdminUser;
use App\Models\Role;
use App\Models\News;

echo "=== Testing Sauti Yetu Foundation Models ===\n\n";

// Test AdminUser model
echo "1. Testing AdminUser Model:\n";
$userCount = AdminUser::count();
echo "   - Total admin users: {$userCount}\n";

$testUser = AdminUser::where('email', 'admin@sautiyetu.org')->first();
if ($testUser) {
    echo "   - Found test user: {$testUser->first_name} {$testUser->last_name} ({$testUser->email})\n";
    echo "   - Status: {$testUser->status}\n";
    echo "   - Password hash exists: " . ((!empty($testUser->password_hash)) ? 'Yes' : 'No') . "\n";
} else {
    echo "   - Test user not found\n";
}

// Test Role model
echo "\n2. Testing Role Model:\n";
try {
    $roleCount = Role::count();
    echo "   - Total roles: {$roleCount}\n";

    $roles = Role::take(3)->get();
    foreach ($roles as $role) {
        echo "   - Role: {$role->name}\n";
    }
} catch (Exception $e) {
    echo "   - Role model error: " . $e->getMessage() . "\n";
}

// Test News model
echo "\n3. Testing News Model:\n";
try {
    $newsCount = News::count();
    echo "   - Total news articles: {$newsCount}\n";

    if ($newsCount > 0) {
        $recentNews = News::latest()->first();
        echo "   - Latest article: {$recentNews->title}\n";
        echo "   - Published: " . ($recentNews->status === 'published' ? 'Yes' : 'No') . "\n";
    }
} catch (Exception $e) {
    echo "   - News model error: " . $e->getMessage() . "\n";
}

// Test Controller instantiation
echo "\n4. Testing Controllers:\n";
try {
    $userController = new App\Http\Controllers\Api\Admin\UserController();
    echo "   - UserController: ✓ Created successfully\n";
} catch (Exception $e) {
    echo "   - UserController error: " . $e->getMessage() . "\n";
}

try {
    $roleController = new App\Http\Controllers\Api\Admin\RoleController();
    echo "   - RoleController: ✓ Created successfully\n";
} catch (Exception $e) {
    echo "   - RoleController error: " . $e->getMessage() . "\n";
}

try {
    $newsController = new App\Http\Controllers\Api\Admin\NewsController();
    echo "   - NewsController: ✓ Created successfully\n";
} catch (Exception $e) {
    echo "   - NewsController error: " . $e->getMessage() . "\n";
}

// Test Authentication
echo "\n5. Testing Authentication:\n";
try {
    $admin = AdminUser::where('email', 'admin@sautiyetu.org')->first();

    if ($admin && \Hash::check('admin123', $admin->password_hash)) {
        echo "   - Password Hash Check: ✓ Credentials are valid\n";
        echo "   - Admin User: {$admin->first_name} {$admin->last_name}\n";
        echo "   - Status: {$admin->status}\n";
    } else {
        echo "   - Password Hash Check: ✗ Credentials failed\n";
    }
} catch (Exception $e) {
    echo "   - Authentication error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
