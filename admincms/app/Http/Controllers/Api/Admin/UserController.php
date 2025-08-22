<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AdminUser::with('roles');

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        // Role filter
        if ($request->has('role') && !empty($request->role)) {
            $query->whereHas('roles', function($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $users = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ]
        ]);
    }

    public function show(AdminUser $user): JsonResponse
    {
        $user->load('roles.permissions');

        return response()->json([
            'status' => 'success',
            'data' => $user
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string|max:255|unique:admin_users,username',
            'email' => 'required|string|email|max:255|unique:admin_users,email',
            'password' => 'required|string|min:8|confirmed',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'status' => 'required|in:active,inactive',
            'roles' => 'array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user = AdminUser::create([
            'username' => $request->username,
            'email' => $request->email,
            'password_hash' => Hash::make($request->password),
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'phone' => $request->phone,
            'status' => $request->status,
            'created_by' => Auth::id(),
        ]);

        // Assign roles
        if ($request->has('roles') && !empty($request->roles)) {
            $user->roles()->sync($request->roles);
        }

        $user->load('roles');

        return response()->json([
            'status' => 'success',
            'message' => 'User created successfully',
            'data' => $user
        ], 201);
    }

    public function update(Request $request, AdminUser $user): JsonResponse
    {
        $request->validate([
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('admin_users', 'username')->ignore($user->id)
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('admin_users', 'email')->ignore($user->id)
            ],
            'password' => 'nullable|string|min:8|confirmed',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'status' => 'required|in:active,inactive',
            'roles' => 'array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user->update([
            'username' => $request->username,
            'email' => $request->email,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'phone' => $request->phone,
            'status' => $request->status,
        ]);

        // Update password if provided
        if ($request->filled('password')) {
            $user->update([
                'password_hash' => Hash::make($request->password),
                'password_changed_at' => now(),
            ]);
        }

        // Update roles
        if ($request->has('roles')) {
            $user->roles()->sync($request->roles);
        }

        $user->load('roles');

        return response()->json([
            'status' => 'success',
            'message' => 'User updated successfully',
            'data' => $user
        ]);
    }

    public function destroy(AdminUser $user): JsonResponse
    {
        // Prevent deleting self
        if ($user->id === Auth::id()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete your own account'
            ], 422);
        }

        // Prevent deleting super admin
        if ($user->isSuperAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete super admin account'
            ], 422);
        }

        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'User deleted successfully'
        ]);
    }

    public function updateStatus(Request $request, AdminUser $user): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:active,inactive'
        ]);

        // Prevent deactivating self
        if ($user->id === Auth::id() && $request->status === 'inactive') {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot deactivate your own account'
            ], 422);
        }

        // Prevent deactivating super admin
        if ($user->isSuperAdmin() && $request->status === 'inactive') {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot deactivate super admin account'
            ], 422);
        }

        $user->update(['status' => $request->status]);

        return response()->json([
            'status' => 'success',
            'message' => 'User status updated successfully',
            'data' => $user
        ]);
    }

    public function resetPassword(Request $request, AdminUser $user): JsonResponse
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user->update([
            'password_hash' => Hash::make($request->password),
            'password_changed_at' => now(),
            'must_change_password' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Password reset successfully'
        ]);
    }
}
