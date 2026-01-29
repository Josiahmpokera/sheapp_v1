<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * List users for the current tenant (admin only).
     * Optional query: role, is_active, per_page.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'role' => ['nullable', 'string', 'in:admin,staff,cashier,manager'],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $tenantId = $request->user()->tenant_id;
        if (! $tenantId) {
            return response()->json(['message' => 'No tenant associated with this account.'], 403);
        }

        $query = User::where('tenant_id', $tenantId)
            ->with('tenant:id,business_name,subscription_tier')
            ->select(['id', 'tenant_id', 'store_id', 'name', 'email', 'username', 'phone_number', 'full_name', 'role', 'is_active', 'status', 'last_login_at', 'created_at']);

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        if ($request->has('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }

        $perPage = $request->integer('per_page', 15);
        $users = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json($users);
    }

    /**
     * Add a new user to the current tenant (admin only).
     */
    public function store(Request $request): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;
        if (! $tenantId) {
            return response()->json(['message' => 'No tenant associated with this account.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in(['admin', 'staff', 'cashier', 'manager'])],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'username' => ['nullable', 'string', 'max:255', 'unique:users,username'],
        ], [
            'email.unique' => 'A user with this email already exists.',
        ]);

        $user = User::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'phone_number' => $validated['phone_number'] ?? null,
            'username' => $validated['username'] ?? null,
            'is_active' => true,
            'status' => 'active',
        ]);

        $user->load('tenant:id,business_name,subscription_tier');

        return response()->json([
            'message' => 'User created successfully.',
            'user' => [
                'id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'store_id' => $user->store_id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'phone_number' => $user->phone_number,
                'full_name' => $user->full_name,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'status' => $user->status,
                'created_at' => $user->created_at,
                'tenant' => $user->tenant ? [
                    'id' => $user->tenant->id,
                    'business_name' => $user->tenant->business_name,
                    'subscription_tier' => $user->tenant->subscription_tier,
                ] : null,
            ],
        ], 201);
    }

    /**
     * Show a user (same tenant only, admin only).
     */
    public function show(Request $request, User $user): JsonResponse
    {
        if ($user->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $user->load('tenant:id,business_name,subscription_tier');

        return response()->json([
            'id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'store_id' => $user->store_id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone_number' => $user->phone_number,
            'full_name' => $user->full_name,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'status' => $user->status,
            'last_login_at' => $user->last_login_at,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'tenant' => $user->tenant ? [
                'id' => $user->tenant->id,
                'business_name' => $user->tenant->business_name,
                'subscription_tier' => $user->tenant->subscription_tier,
            ] : null,
        ]);
    }

    /**
     * Update a user (same tenant only, admin only). Cannot change own role.
     */
    public function update(Request $request, User $user): JsonResponse
    {
        if ($user->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['sometimes', 'string', Rule::in(['admin', 'staff', 'cashier', 'manager'])],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'username' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && isset($validated['role'])) {
            return response()->json(['message' => 'You cannot change your own role.'], 422);
        }

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);
        $user->load('tenant:id,business_name,subscription_tier');

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => [
                'id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'store_id' => $user->store_id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'phone_number' => $user->phone_number,
                'full_name' => $user->full_name,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'status' => $user->status,
                'last_login_at' => $user->last_login_at,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ],
        ]);
    }
}
