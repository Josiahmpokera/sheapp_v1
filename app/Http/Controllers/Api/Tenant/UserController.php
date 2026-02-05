<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use App\Models\UserTenant;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    protected PermissionService $permissionService;

    public function __construct(PermissionService $permissionService)
    {
        $this->permissionService = $permissionService;
    }

    /**
     * List users for the current tenant (admin only).
     * Uses user_tenants table for membership, falls back to tenant_id for legacy.
     * Optional query: role, is_active, status, store_id, search, per_page.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'role' => ['nullable', 'string', 'in:owner,admin,staff,cashier,manager'],
            'is_active' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', 'in:active,suspended,blocked'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $tenantId = $request->user()->tenant_id;
        if (! $tenantId) {
            return response()->json(['message' => 'No tenant associated with this account.'], 403);
        }

        // Get users who have membership in this tenant OR have legacy tenant_id
        $query = User::where(function ($q) use ($tenantId) {
                $q->whereHas('tenant_memberships', function ($membershipQuery) use ($tenantId) {
                    $membershipQuery->where('tenant_id', $tenantId)
                                    ->where('is_active', true);
                })
                ->orWhere('tenant_id', $tenantId);
            })
            ->with([
                'tenant:id,business_name,subscription_tier', 
                'store:id,name',
                'tenant_memberships' => function ($q) use ($tenantId) {
                    $q->where('tenant_id', $tenantId);
                }
            ])
            ->select(['id', 'tenant_id', 'store_id', 'name', 'email', 'username', 'phone_number', 'full_name', 'role', 'is_active', 'status', 'last_login_at', 'created_at']);

        // Filter by role (check both user.role and user_tenants.role)
        if ($request->filled('role')) {
            $role = $request->role;
            $query->where(function ($q) use ($role, $tenantId) {
                $q->whereHas('tenant_memberships', function ($membershipQuery) use ($role, $tenantId) {
                    $membershipQuery->where('tenant_id', $tenantId)
                                    ->where('role', $role);
                })
                ->orWhere('role', $role);
            });
        }
        
        if ($request->has('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $perPage = $request->integer('per_page', 15);
        $users = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Enhance with tenant membership info
        $users->getCollection()->transform(function ($user) use ($tenantId) {
            $membership = $user->tenant_memberships->first();
            $user->effective_role = $membership?->role ?? $user->role;
            $user->is_owner = $membership?->is_owner ?? false;
            $user->job_title = $membership?->job_title;
            unset($user->tenant_memberships); // Clean up relation data
            return $user;
        });

        return response()->json($users);
    }

    /**
     * Add a new user to the current tenant (admin only).
     * 
     * This creates:
     * - A new User record (if email doesn't exist) OR invites existing user
     * - A UserTenant membership record
     * - Tenant-scoped permissions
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
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'], // Optional for existing users
            'role' => ['required', 'string', Rule::in(['admin', 'staff', 'cashier', 'manager'])],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'username' => ['nullable', 'string', 'max:255'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'pin_code' => ['nullable', 'string', 'digits:4'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
            'grant_default_permissions' => ['nullable', 'boolean'],
        ], [
            'pin_code.digits' => 'PIN code must be exactly 4 digits.',
        ]);

        // Check if user already exists
        $existingUser = User::where('email', $validated['email'])->first();
        
        // If user exists, check if already in this tenant
        if ($existingUser) {
            $existingMembership = UserTenant::where('user_id', $existingUser->id)
                ->where('tenant_id', $tenantId)
                ->first();
            
            if ($existingMembership) {
                if ($existingMembership->is_active) {
                    return response()->json([
                        'message' => 'This user is already a member of this business.',
                    ], 422);
                } else {
                    // Reactivate membership
                    $existingMembership->update([
                        'is_active' => true,
                        'status' => UserTenant::STATUS_ACTIVE,
                        'role' => $validated['role'],
                        'job_title' => $validated['job_title'] ?? null,
                    ]);
                    
                    return response()->json([
                        'message' => 'User membership reactivated.',
                        'user' => $this->formatUserResponse($existingUser),
                    ]);
                }
            }
        }

        // Validate store belongs to same tenant
        if (! empty($validated['store_id'])) {
            $store = Store::where('id', $validated['store_id'])
                ->where('tenant_id', $tenantId)
                ->first();
            if (! $store) {
                return response()->json(['message' => 'Invalid store for this tenant.'], 422);
            }
        }

        // Validate permissions if provided
        if (! empty($validated['permissions'])) {
            $invalid = $this->permissionService->validatePermissions($validated['permissions']);
            if (! empty($invalid)) {
                return response()->json([
                    'message' => 'Invalid permission keys provided.',
                    'invalid_permissions' => $invalid,
                ], 422);
            }
        }

        // For new users, password is required
        if (!$existingUser && empty($validated['password'])) {
            return response()->json([
                'message' => 'Password is required for new users.',
            ], 422);
        }

        $user = DB::transaction(function () use ($validated, $tenantId, $admin, $existingUser) {
            if ($existingUser) {
                // Add existing user to this tenant
                $user = $existingUser;
            } else {
                // Create new user
                $user = User::create([
                    'tenant_id' => $tenantId,
                    'store_id' => $validated['store_id'] ?? null,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role' => $validated['role'],
                    'phone_number' => $validated['phone_number'] ?? null,
                    'username' => $validated['username'] ?? null,
                    'pin_code' => isset($validated['pin_code']) ? Hash::make($validated['pin_code']) : null,
                    'is_active' => true,
                    'status' => 'active',
                ]);
            }

            // Create tenant membership
            UserTenant::create([
                'user_id' => $user->id,
                'tenant_id' => $tenantId,
                'role' => $validated['role'],
                'is_owner' => false,
                'is_primary' => !$existingUser, // Primary only for new users
                'is_active' => true,
                'status' => UserTenant::STATUS_ACTIVE,
                'job_title' => $validated['job_title'] ?? null,
                'joined_at' => now(),
                'invited_by' => $admin->id,
            ]);

            // Grant permissions (tenant-scoped)
            $grantDefaultPerms = $validated['grant_default_permissions'] ?? true;
            if (! empty($validated['permissions'])) {
                // Grant specific permissions
                $this->permissionService->grantPermissions($user, $validated['permissions'], $admin->id, $tenantId);
            } elseif ($grantDefaultPerms) {
                // Grant default role permissions
                $this->permissionService->grantRoleDefaults($user, $admin->id, $validated['role'], $tenantId);
            }

            return $user;
        });

        $user->load(['tenant:id,business_name,subscription_tier', 'store:id,name']);
        $permissions = $this->permissionService->getUserPermissions($user, $tenantId);

        $message = $existingUser 
            ? 'Existing user added to this business successfully.'
            : 'User created successfully.';

        return response()->json([
            'message' => $message,
            'user' => $this->formatUserResponse($user, $permissions),
            'is_existing_user' => (bool) $existingUser,
        ], 201);
    }

    /**
     * Show a user (same tenant only, admin only).
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        
        // Check if user belongs to this tenant (via membership or legacy tenant_id)
        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $user->load(['tenant:id,business_name,subscription_tier', 'store:id,name']);
        $permissions = $this->permissionService->getUserPermissionsDetailed($user, $tenantId);
        
        // Get membership info for this tenant
        $membership = $user->getMembershipForTenant($tenantId);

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
            'effective_role' => $membership?->role ?? $user->role,
            'job_title' => $membership?->job_title,
            'is_active' => $user->is_active,
            'status' => $user->status,
            'membership_status' => $membership?->status ?? 'active',
            'has_pin' => ! empty($user->pin_code),
            'is_owner' => $this->isOwner($user, $tenantId),
            'last_login_at' => $user->last_login_at,
            'joined_at' => $membership?->joined_at,
            'last_accessed_at' => $membership?->last_accessed_at,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'tenant' => $user->tenant ? [
                'id' => $user->tenant->id,
                'business_name' => $user->tenant->business_name,
                'subscription_tier' => $user->tenant->subscription_tier,
            ] : null,
            'store' => $user->store ? [
                'id' => $user->store->id,
                'name' => $user->store->name,
            ] : null,
            'permissions' => $permissions,
            'business_count' => $user->active_tenant_memberships()->count(),
        ]);
    }

    /**
     * Update a user (same tenant only, admin only). Cannot change own role.
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // Protect owner from role/status changes by non-owners
        if ($this->isOwner($user, $tenantId) && ! $this->isOwner($admin, $tenantId) && $user->id !== $admin->id) {
            return response()->json(['message' => 'You cannot modify the owner account.'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['sometimes', 'string', Rule::in(['owner', 'admin', 'staff', 'cashier', 'manager'])],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'username' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'job_title' => ['nullable', 'string', 'max:100'],
        ]);

        // Prevent self role change
        if ($user->id === $admin->id && isset($validated['role'])) {
            return response()->json(['message' => 'You cannot change your own role.'], 422);
        }

        // Prevent changing owner's role (owner must remain owner)
        if ($this->isOwner($user, $tenantId) && isset($validated['role']) && $validated['role'] !== 'owner' && $validated['role'] !== 'admin') {
            return response()->json(['message' => 'The owner must remain an owner or admin.'], 422);
        }

        // Validate store belongs to same tenant
        if (isset($validated['store_id']) && $validated['store_id'] !== null) {
            $store = Store::where('id', $validated['store_id'])
                ->where('tenant_id', $tenantId)
                ->first();
            if (! $store) {
                return response()->json(['message' => 'Invalid store for this tenant.'], 422);
            }
        }

        DB::transaction(function () use ($user, $validated, $tenantId) {
            // Update user record
            $userUpdates = array_intersect_key($validated, array_flip(['name', 'email', 'phone_number', 'username', 'store_id']));
            if (!empty($userUpdates)) {
                $user->update($userUpdates);
            }
            
            // Update legacy role field
            if (isset($validated['role'])) {
                $user->update(['role' => $validated['role']]);
            }
            
            // Update tenant membership
            $membershipUpdates = [];
            if (isset($validated['role'])) {
                $membershipUpdates['role'] = $validated['role'];
            }
            if (isset($validated['job_title'])) {
                $membershipUpdates['job_title'] = $validated['job_title'];
            }
            
            if (!empty($membershipUpdates)) {
                UserTenant::where('user_id', $user->id)
                    ->where('tenant_id', $tenantId)
                    ->update($membershipUpdates);
            }
        });

        $user->load(['tenant:id,business_name,subscription_tier', 'store:id,name']);

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => $this->formatUserResponse($user),
        ]);
    }

    /**
     * Suspend a user (sets status to suspended and is_active to false).
     * Suspends both the user account and their tenant membership.
     */
    public function suspend(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // Cannot suspend self
        if ($user->id === $admin->id) {
            return response()->json(['message' => 'You cannot suspend yourself.'], 422);
        }

        // Cannot suspend owner
        if ($this->isOwner($user, $tenantId)) {
            return response()->json(['message' => 'The owner account cannot be suspended.'], 403);
        }

        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($user, $tenantId) {
            // Suspend tenant membership
            UserTenant::where('user_id', $user->id)
                ->where('tenant_id', $tenantId)
                ->update([
                    'status' => UserTenant::STATUS_SUSPENDED,
                ]);
            
            // If user's primary tenant is this one, suspend user too
            if ($user->tenant_id === $tenantId) {
                $user->update([
                    'status' => 'suspended',
                    'is_active' => false,
                ]);
            }
        });

        return response()->json([
            'message' => 'User suspended successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'is_active' => $user->is_active,
            ],
        ]);
    }

    /**
     * Block a user (sets status to blocked and is_active to false).
     * More severe than suspension. Blocks both user and tenant membership.
     */
    public function block(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // Cannot block self
        if ($user->id === $admin->id) {
            return response()->json(['message' => 'You cannot block yourself.'], 422);
        }

        // Cannot block owner
        if ($this->isOwner($user, $tenantId)) {
            return response()->json(['message' => 'The owner account cannot be blocked.'], 403);
        }

        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($user, $tenantId) {
            // Block tenant membership
            UserTenant::where('user_id', $user->id)
                ->where('tenant_id', $tenantId)
                ->update([
                    'is_active' => false,
                    'status' => UserTenant::STATUS_BLOCKED,
                ]);
            
            // If user's primary tenant is this one, block user too
            if ($user->tenant_id === $tenantId) {
                $user->update([
                    'status' => 'blocked',
                    'is_active' => false,
                ]);
            }
        });

        return response()->json([
            'message' => 'User blocked successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'is_active' => $user->is_active,
            ],
        ]);
    }

    /**
     * Activate a user (sets status to active and is_active to true).
     * Activates both user and tenant membership.
     */
    public function activate(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        DB::transaction(function () use ($user, $tenantId) {
            // Activate tenant membership
            UserTenant::where('user_id', $user->id)
                ->where('tenant_id', $tenantId)
                ->update([
                    'is_active' => true,
                    'status' => UserTenant::STATUS_ACTIVE,
                ]);
            
            // If user's primary tenant is this one, activate user too
            if ($user->tenant_id === $tenantId) {
                $user->update([
                    'status' => 'active',
                    'is_active' => true,
                ]);
            }
        });

        return response()->json([
            'message' => 'User activated successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'is_active' => $user->is_active,
            ],
        ]);
    }

    /**
     * Reset a user's password (admin action).
     * Can either set a specific password or generate a temporary one.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // Get user's role in this tenant
        $membership = $user->getMembershipForTenant($tenantId);
        $userRole = $membership?->role ?? $user->role;

        // Only owner can reset another admin's password
        if (in_array($userRole, ['admin', 'owner']) && $user->id !== $admin->id && ! $this->isOwner($admin, $tenantId)) {
            return response()->json(['message' => 'Only the owner can reset another admin\'s password.'], 403);
        }

        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'generate_temporary' => ['nullable', 'boolean'],
        ]);

        $temporaryPassword = null;

        if (! empty($validated['password'])) {
            $user->update([
                'password' => Hash::make($validated['password']),
            ]);
        } elseif ($validated['generate_temporary'] ?? false) {
            $temporaryPassword = Str::random(12);
            $user->update([
                'password' => Hash::make($temporaryPassword),
            ]);
        } else {
            return response()->json([
                'message' => 'Please provide a new password or set generate_temporary to true.',
            ], 422);
        }

        $response = [
            'message' => 'Password reset successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ];

        if ($temporaryPassword) {
            $response['temporary_password'] = $temporaryPassword;
            $response['note'] = 'Please share this temporary password securely. The user should change it immediately after logging in.';
        }

        return response()->json($response);
    }

    /**
     * Change the authenticated user's own password.
     */
    public function changeOwnPassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'message' => 'Password changed successfully.',
        ]);
    }

    /**
     * Set or update a user's PIN code.
     */
    public function setPin(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'pin_code' => ['required', 'string', 'digits:4'],
        ], [
            'pin_code.digits' => 'PIN code must be exactly 4 digits.',
        ]);

        $user->update([
            'pin_code' => Hash::make($validated['pin_code']),
        ]);

        return response()->json([
            'message' => 'PIN code set successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'has_pin' => true,
            ],
        ]);
    }

    /**
     * Reset (remove) a user's PIN code.
     */
    public function resetPin(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $user->update([
            'pin_code' => null,
        ]);

        return response()->json([
            'message' => 'PIN code reset successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'has_pin' => false,
            ],
        ]);
    }

    /**
     * Set the authenticated user's own PIN code.
     */
    public function setOwnPin(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'pin_code' => ['required', 'string', 'digits:4'],
        ], [
            'pin_code.digits' => 'PIN code must be exactly 4 digits.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Password is incorrect.'], 422);
        }

        $user->update([
            'pin_code' => Hash::make($validated['pin_code']),
        ]);

        return response()->json([
            'message' => 'PIN code set successfully.',
        ]);
    }

    /**
     * Assign a user to a store (branch).
     */
    public function assignStore(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
        ]);

        // Validate store belongs to same tenant if provided
        if (! empty($validated['store_id'])) {
            $store = Store::where('id', $validated['store_id'])
                ->where('tenant_id', $tenantId)
                ->first();
            if (! $store) {
                return response()->json(['message' => 'Invalid store for this tenant.'], 422);
            }
        }

        $user->update([
            'store_id' => $validated['store_id'] ?? null,
        ]);

        $user->load('store:id,name');

        return response()->json([
            'message' => $validated['store_id'] ? 'User assigned to store successfully.' : 'User removed from store.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'store_id' => $user->store_id,
                'store' => $user->store ? [
                    'id' => $user->store->id,
                    'name' => $user->store->name,
                ] : null,
            ],
        ]);
    }

    /**
     * Get a user's permissions (tenant-scoped).
     */
    public function getPermissions(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $permissions = $this->permissionService->getUserPermissionsDetailed($user, $tenantId);
        $membership = $user->getMembershipForTenant($tenantId);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'effective_role' => $membership?->role ?? $user->role,
            ],
            'permissions' => $permissions,
            'total_count' => count($permissions),
        ]);
    }

    /**
     * Grant permissions to a user (tenant-scoped).
     */
    public function grantPermissions(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string'],
        ]);

        // Validate permissions
        $invalid = $this->permissionService->validatePermissions($validated['permissions']);
        if (! empty($invalid)) {
            return response()->json([
                'message' => 'Invalid permission keys provided.',
                'invalid_permissions' => $invalid,
            ], 422);
        }

        $granted = $this->permissionService->grantPermissions($user, $validated['permissions'], $admin->id, $tenantId);

        return response()->json([
            'message' => 'Permissions granted successfully.',
            'granted' => $granted,
            'already_had' => array_diff($validated['permissions'], $granted),
        ]);
    }

    /**
     * Revoke permissions from a user (tenant-scoped).
     */
    public function revokePermissions(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string'],
        ]);

        $revoked = $this->permissionService->revokePermissions($user, $validated['permissions'], $tenantId);

        return response()->json([
            'message' => 'Permissions revoked successfully.',
            'revoked' => $revoked,
            'not_found' => array_diff($validated['permissions'], $revoked),
        ]);
    }

    /**
     * Set exact permissions for a user (tenant-scoped, replace all).
     */
    public function setPermissions(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => ['required', 'string'],
        ]);

        // Validate permissions
        $invalid = $this->permissionService->validatePermissions($validated['permissions']);
        if (! empty($invalid)) {
            return response()->json([
                'message' => 'Invalid permission keys provided.',
                'invalid_permissions' => $invalid,
            ], 422);
        }

        $this->permissionService->setPermissions($user, $validated['permissions'], $admin->id, $tenantId);

        return response()->json([
            'message' => 'Permissions set successfully.',
            'permissions' => $validated['permissions'],
        ]);
    }

    /**
     * Reset permissions to role defaults (tenant-scoped).
     */
    public function resetPermissionsToDefault(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // Get user's effective role in this tenant
        $membership = $user->getMembershipForTenant($tenantId);
        $effectiveRole = $membership?->role ?? $user->role;

        // Revoke all and grant defaults for this tenant
        $this->permissionService->revokeAllPermissions($user, $tenantId);
        $granted = $this->permissionService->grantRoleDefaults($user, $admin->id, $effectiveRole, $tenantId);

        return response()->json([
            'message' => 'Permissions reset to role defaults.',
            'role' => $effectiveRole,
            'permissions' => $granted,
        ]);
    }

    /**
     * Get all available permissions (for UI).
     */
    public function availablePermissions(Request $request): JsonResponse
    {
        $byModule = $this->permissionService->getPermissionsByModule();

        return response()->json([
            'permissions_by_module' => $byModule,
            'modules' => config('permissions.modules'),
            'role_defaults' => config('permissions.role_defaults'),
        ]);
    }

    /**
     * Get current user's own profile (with multi-tenant info).
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;
        
        $user->load(['tenant:id,business_name,subscription_tier', 'store:id,name']);
        $permissions = $this->permissionService->getUserPermissionsDetailed($user, $tenantId);
        
        // Get membership info for current tenant
        $membership = $tenantId ? $user->getMembershipForTenant($tenantId) : null;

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
            'effective_role' => $membership?->role ?? $user->role,
            'job_title' => $membership?->job_title,
            'is_active' => $user->is_active,
            'status' => $user->status,
            'has_pin' => ! empty($user->pin_code),
            'is_owner' => $this->isOwner($user, $tenantId),
            'last_login_at' => $user->last_login_at,
            'created_at' => $user->created_at,
            'tenant' => $user->tenant ? [
                'id' => $user->tenant->id,
                'business_name' => $user->tenant->business_name,
                'subscription_tier' => $user->tenant->subscription_tier,
            ] : null,
            'store' => $user->store ? [
                'id' => $user->store->id,
                'name' => $user->store->name,
            ] : null,
            'permissions' => $permissions,
            'business_count' => $user->active_tenant_memberships()->count(),
            'has_multiple_businesses' => $user->active_tenant_memberships()->count() > 1,
        ]);
    }

    /**
     * Update current user's own profile.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'username' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
        ]);

        $user->update($validated);
        $user->load(['tenant:id,business_name,subscription_tier', 'store:id,name']);

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $this->formatUserResponse($user),
        ]);
    }

    /**
     * Remove a user from this tenant.
     * 
     * If user belongs to multiple tenants, only removes membership.
     * If this is user's only tenant, soft-deletes the user account.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        if (!$this->userBelongsToTenant($user, $tenantId)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // Cannot delete self
        if ($user->id === $admin->id) {
            return response()->json(['message' => 'You cannot remove yourself.'], 422);
        }

        // Cannot delete owner
        if ($this->isOwner($user, $tenantId)) {
            return response()->json(['message' => 'The owner account cannot be removed.'], 403);
        }

        DB::transaction(function () use ($user, $tenantId) {
            // Revoke all permissions for this tenant
            $this->permissionService->revokeAllPermissions($user, $tenantId);
            
            // Remove tenant membership
            UserTenant::where('user_id', $user->id)
                ->where('tenant_id', $tenantId)
                ->delete();
            
            // Check if user has other tenants
            $otherMemberships = UserTenant::where('user_id', $user->id)
                ->where('is_active', true)
                ->count();
            
            if ($otherMemberships === 0) {
                // This was user's only tenant - soft delete user account
                $user->update([
                    'status' => 'blocked',
                    'is_active' => false,
                    'email' => "deleted_{$user->id}@deleted.local",
                    'username' => null,
                    'tenant_id' => null,
                ]);
            } else {
                // User has other tenants - just clear current tenant if it was this one
                if ($user->tenant_id === $tenantId) {
                    // Set to first available tenant
                    $nextMembership = UserTenant::where('user_id', $user->id)
                        ->where('is_active', true)
                        ->first();
                    
                    $user->update([
                        'tenant_id' => $nextMembership?->tenant_id,
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'User removed from this business successfully.',
        ]);
    }

    /**
     * Check if a user belongs to a specific tenant.
     */
    protected function userBelongsToTenant(User $user, string $tenantId): bool
    {
        // Check via UserTenant membership first
        $hasMembership = UserTenant::where('user_id', $user->id)
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->exists();
        
        if ($hasMembership) {
            return true;
        }
        
        // Fallback to legacy tenant_id
        return $user->tenant_id === $tenantId;
    }

    /**
     * Check if a user is the tenant owner.
     * First checks UserTenant for owner flag, falls back to legacy check.
     */
    protected function isOwner(User $user, ?string $tenantId = null): bool
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        
        if (!$tenantId) {
            return false;
        }
        
        // Check UserTenant membership first
        $membership = UserTenant::where('user_id', $user->id)
            ->where('tenant_id', $tenantId)
            ->first();
        
        if ($membership) {
            return $membership->is_owner || $membership->role === UserTenant::ROLE_OWNER;
        }
        
        // Fallback: Owner is the first admin user created for the tenant
        $firstAdmin = User::where('tenant_id', $tenantId)
            ->where('role', 'admin')
            ->orderBy('created_at', 'asc')
            ->first();

        return $firstAdmin && $firstAdmin->id === $user->id;
    }

    /**
     * Format user response consistently.
     */
    protected function formatUserResponse(User $user, ?array $permissions = null): array
    {
        return [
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
            'has_pin' => ! empty($user->pin_code),
            'is_owner' => $this->isOwner($user),
            'last_login_at' => $user->last_login_at,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'tenant' => $user->tenant ? [
                'id' => $user->tenant->id,
                'business_name' => $user->tenant->business_name,
                'subscription_tier' => $user->tenant->subscription_tier,
            ] : null,
            'store' => $user->store ? [
                'id' => $user->store->id,
                'name' => $user->store->name,
            ] : null,
            'permissions' => $permissions,
        ];
    }
}
