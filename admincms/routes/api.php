<?php

use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\NewsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public API routes (no authentication required)
Route::prefix('v1')->group(function () {

    // News and content (TODO: Create public controllers)
    Route::get('/news', function () {
        return response()->json(['message' => 'Public news endpoint - TODO']);
    });
    Route::get('/news/{slug}', function ($slug) {
        return response()->json(['message' => 'Public news detail - TODO', 'slug' => $slug]);
    });
    Route::get('/news/category/{category}', function ($category) {
        return response()->json(['message' => 'News by category - TODO', 'category' => $category]);
    });
    Route::get('/news/featured', function () {
        return response()->json(['message' => 'Featured news - TODO']);
    });

    // Pages and content (TODO: Create public controllers)
    Route::get('/pages/{slug}', function ($slug) {
        return response()->json(['message' => 'Page endpoint - TODO', 'slug' => $slug]);
    });
    Route::get('/sliders', function () {
        return response()->json(['message' => 'Sliders endpoint - TODO']);
    });
    Route::get('/gallery', function () {
        return response()->json(['message' => 'Gallery endpoint - TODO']);
    });
    Route::get('/team', function () {
        return response()->json(['message' => 'Team endpoint - TODO']);
    });
    Route::get('/events', function () {
        return response()->json(['message' => 'Events endpoint - TODO']);
    });
    Route::get('/programs', function () {
        return response()->json(['message' => 'Programs endpoint - TODO']);
    });

    // Contact and donations (TODO: Create public controllers)
    Route::post('/contact-messages', function () {
        return response()->json(['message' => 'Contact message endpoint - TODO']);
    })->middleware('throttle:10,1');

    Route::post('/donations', function () {
        return response()->json(['message' => 'Donations endpoint - TODO']);
    })->middleware('throttle:10,1');

    // Settings (TODO: Create public controller)
    Route::get('/settings', function () {
        return response()->json(['message' => 'Public settings endpoint - TODO']);
    });
});

// Admin authentication routes (no middleware required)
Route::prefix('admin')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
});

// Admin protected routes (require authentication and permissions)
Route::prefix('admin')->middleware(['auth:sanctum'])->group(function () {

    // User Management
    Route::apiResource('users', UserController::class);
    Route::put('/users/{user}/status', [UserController::class, 'updateStatus']);
    Route::put('/users/{user}/reset-password', [UserController::class, 'resetPassword']);

    // Role Management
    Route::apiResource('roles', RoleController::class);
    Route::post('/roles/{role}/assign-permissions', [RoleController::class, 'assignPermissions']);
    Route::get('/roles-select', [RoleController::class, 'getAllRolesForSelect']);

    // News Management
    Route::apiResource('news', NewsController::class);
    Route::put('/news/{news}/status', [NewsController::class, 'updateStatus']);
    Route::put('/news/{news}/toggle-featured', [NewsController::class, 'toggleFeatured']);
    Route::get('/news-categories', [NewsController::class, 'getCategories']);

    // Permissions (TODO: Create permission controller)
    Route::get('/permissions', function () {
        return response()->json(['message' => 'Permissions list - TODO']);
    });

    // Dashboard Statistics (TODO: Create dashboard controller)
    Route::get('/dashboard/stats', function () {
        return response()->json(['message' => 'Dashboard stats - TODO']);
    });

    // Additional management endpoints (TODO: Create remaining controllers)
    Route::get('/pages', function () {
        return response()->json(['message' => 'Admin pages endpoint - TODO']);
    });
    Route::get('/gallery-admin', function () {
        return response()->json(['message' => 'Admin gallery endpoint - TODO']);
    });
    Route::get('/team-admin', function () {
        return response()->json(['message' => 'Admin team endpoint - TODO']);
    });
    Route::get('/events-admin', function () {
        return response()->json(['message' => 'Admin events endpoint - TODO']);
    });
    Route::get('/programs-admin', function () {
        return response()->json(['message' => 'Admin programs endpoint - TODO']);
    });
    Route::get('/contact-messages', function () {
        return response()->json(['message' => 'Admin contact messages - TODO']);
    });
    Route::get('/donations-admin', function () {
        return response()->json(['message' => 'Admin donations - TODO']);
    });
    Route::get('/settings-admin', function () {
        return response()->json(['message' => 'Admin settings - TODO']);
    });
});
