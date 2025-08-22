<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Handle admin login request.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $adminUser = AdminUser::where('email', $request->email)
            ->orWhere('username', $request->email)
            ->first();

        if (!$adminUser) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$this->validatePassword($adminUser, $request->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($adminUser->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => ['Your account is not active.'],
            ]);
        }

        // Update login stats
        $adminUser->update([
            'last_login' => now(),
            'login_count' => $adminUser->login_count + 1,
        ]);

        // Create a Sanctum token instead of session login
        $token = $adminUser->createToken('admin-token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => $this->formatUserData($adminUser),
                'token' => $token,
            ],
        ]);
    }

    /**
     * Handle admin logout request.
     */
    public function logout(Request $request): JsonResponse
    {
        // Revoke current token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Get current authenticated admin user.
     */
    public function me(): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();

        if (!$user || !($user instanceof AdminUser)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthenticated',
            ], 401);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => $this->formatUserData($user),
            ],
        ]);
    }

    /**
     * Validate password using the existing password_hash field.
     */
    private function validatePassword(AdminUser $user, string $password): bool
    {
        return Hash::check($password, $user->password_hash);
    }

    /**
     * Format user data for API response.
     */
    private function formatUserData(AdminUser $user): array
    {
        $user->load('roles.permissions');

        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'full_name' => $user->full_name,
            'phone' => $user->phone,
            'avatar' => $user->avatar,
            'status' => $user->status,
            'last_login' => $user->last_login?->toISOString(),
            'is_super_admin' => $user->isSuperAdmin(),
            'roles' => $user->roles->map(function ($role) {
                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'display_name' => $role->display_name,
                    'description' => $role->description,
                ];
            }),
            'permissions' => $user->roles->flatMap->permissions->unique('id')->map(function ($permission) {
                return [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'display_name' => $permission->display_name,
                    'module' => $permission->module,
                ];
            })->values(),
        ];
    }
}
