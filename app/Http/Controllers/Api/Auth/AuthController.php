<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new business (tenant) and its first admin user.
     * Rate limited: 3 attempts per 15 minutes per IP.
     * 
     * Creates:
     * - A new Tenant (business)
     * - A new User (if email doesn't exist) OR links existing user
     * - A UserTenant record marking user as owner
     */
    public function registerBusiness(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['nullable', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'max:20', 'unique:tenants,phone_number'],
            'email' => ['nullable', 'email', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'string', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'phone_number.unique' => 'A business with this phone number is already registered.',
            'admin_email.required' => 'Admin email is required.',
        ]);

        // Check if user with this email exists
        $existingUser = User::where('email', $validated['admin_email'])->first();
        
        // If user exists and has a password, they must use "add business" flow instead
        if ($existingUser && $existingUser->password) {
            throw ValidationException::withMessages([
                'admin_email' => ['This email is already registered. Please login and add a new business from your account.'],
            ]);
        }

        $tenant = null;
        $user = null;
        $isNewUser = !$existingUser;

        DB::transaction(function () use ($validated, &$tenant, &$user, $existingUser, $isNewUser) {
            // Create the tenant/business
            $tenant = Tenant::create([
                'business_name' => $validated['business_name'],
                'business_type' => $validated['business_type'] ?? null,
                'phone_number' => $validated['phone_number'],
                'email' => $validated['email'] ?? $validated['admin_email'],
                'subscription_tier' => 'FREE',
                'is_active' => true,
                'sync_status' => 'synced',
            ]);

            // Create or use existing user
            if ($isNewUser) {
                $user = User::create([
                    'tenant_id' => $tenant->id, // Set current tenant context
                    'name' => $validated['admin_name'],
                    'email' => $validated['admin_email'],
                    'password' => Hash::make($validated['admin_password']),
                    'role' => 'owner', // Owner role for business creator
                    'is_active' => true,
                    'status' => 'active',
                ]);
            } else {
                $user = $existingUser;
                $user->update([
                    'tenant_id' => $tenant->id, // Switch context to new tenant
                    'name' => $validated['admin_name'],
                    'password' => Hash::make($validated['admin_password']),
                    'role' => 'owner',
                    'is_active' => true,
                    'status' => 'active',
                ]);
            }

            // Create the user-tenant membership as owner
            UserTenant::create([
                'user_id' => $user->id,
                'tenant_id' => $tenant->id,
                'role' => UserTenant::ROLE_OWNER,
                'is_owner' => true,
                'is_primary' => true, // First business is primary
                'is_active' => true,
                'status' => UserTenant::STATUS_ACTIVE,
                'job_title' => 'Business Owner',
                'joined_at' => now(),
            ]);
        });

        $token = auth('api')->login($user);

        return response()->json([
            'message' => 'Business and admin account created successfully.',
            'tenant' => [
                'id' => $tenant->id,
                'business_name' => $tenant->business_name,
                'business_type' => $tenant->business_type,
                'phone_number' => $tenant->phone_number,
                'email' => $tenant->email,
                'subscription_tier' => $tenant->subscription_tier,
            ],
            'user' => $this->userResponse($user),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) auth('api')->factory()->getTTL() * 60,
        ], 201);
    }

    /**
     * Login: get JWT for the given credentials.
     * Rate limited: 5 attempts per minute per IP.
     * 
     * If user belongs to multiple businesses:
     * - Returns list of available businesses
     * - Sets primary business as current context
     * - Client can switch business using /switch-tenant endpoint
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'tenant_id' => ['nullable', 'uuid'], // Optional: login directly to specific tenant
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account is inactive. Contact your administrator.'],
            ]);
        }

        // Get all active tenant memberships
        $memberships = $user->tenant_memberships()
            ->where('is_active', true)
            ->where('status', UserTenant::STATUS_ACTIVE)
            ->with('tenant')
            ->get();

        // Filter out memberships where tenant is inactive
        $activeMemberships = $memberships->filter(function ($membership) {
            return $membership->tenant && $membership->tenant->is_active;
        });

        if ($activeMemberships->isEmpty()) {
            // Fallback to legacy tenant_id check
            if ($user->tenant_id && $user->tenant && ! $user->tenant->is_active) {
                throw ValidationException::withMessages([
                    'email' => ['This business account is inactive.'],
                ]);
            }
        }

        // Determine which tenant to log into
        $targetTenantId = null;
        $targetMembership = null;

        if ($request->filled('tenant_id')) {
            // User specified a tenant to log into
            $targetMembership = $activeMemberships->firstWhere('tenant_id', $request->tenant_id);
            if (!$targetMembership) {
                throw ValidationException::withMessages([
                    'tenant_id' => ['You do not have access to this business.'],
                ]);
            }
            $targetTenantId = $request->tenant_id;
        } else {
            // Use primary tenant or first available
            $targetMembership = $activeMemberships->firstWhere('is_primary', true)
                ?? $activeMemberships->first();
            $targetTenantId = $targetMembership?->tenant_id ?? $user->tenant_id;
        }

        // Update user's current tenant context
        if ($targetTenantId) {
            $user->tenant_id = $targetTenantId;
            $user->save();
        }

        // Update last login and membership access time
        $user->update(['last_login_at' => now()]);
        $targetMembership?->touchLastAccessed();

        $token = auth('api')->login($user);

        // Build response with available businesses
        $businesses = $activeMemberships->map(function ($membership) {
            return [
                'id' => $membership->tenant->id,
                'business_name' => $membership->tenant->business_name,
                'business_type' => $membership->tenant->business_type,
                'subscription_tier' => $membership->tenant->subscription_tier,
                'role' => $membership->role,
                'is_owner' => $membership->is_owner,
                'is_primary' => $membership->is_primary,
                'job_title' => $membership->job_title,
            ];
        })->values();

        // If no memberships but has legacy tenant_id, include that
        if ($businesses->isEmpty() && $user->tenant) {
            $businesses = collect([[
                'id' => $user->tenant->id,
                'business_name' => $user->tenant->business_name,
                'business_type' => $user->tenant->business_type,
                'subscription_tier' => $user->tenant->subscription_tier,
                'role' => $user->role,
                'is_owner' => $user->role === 'owner',
                'is_primary' => true,
                'job_title' => null,
            ]]);
        }

        $response = [
            'message' => 'Login successful.',
            'user' => $this->userResponse($user),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) auth('api')->factory()->getTTL() * 60,
        ];

        // Include business info
        $response['current_business'] = $user->tenant ? [
            'id' => $user->tenant->id,
            'business_name' => $user->tenant->business_name,
            'subscription_tier' => $user->tenant->subscription_tier,
        ] : null;

        // Include all available businesses if user has multiple
        if ($businesses->count() > 1) {
            $response['has_multiple_businesses'] = true;
            $response['available_businesses'] = $businesses;
        } else {
            $response['has_multiple_businesses'] = false;
        }

        return response()->json($response);
    }

    /**
     * Switch to a different business/tenant.
     * User must have active membership in the target tenant.
     */
    public function switchTenant(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'uuid', 'exists:tenants,id'],
        ]);

        $user = auth('api')->user();
        $tenantId = $validated['tenant_id'];

        // Check user has active membership
        $membership = $user->getMembershipForTenant($tenantId);

        if (!$membership || !$membership->isActiveInTenant()) {
            return response()->json([
                'message' => 'You do not have access to this business.',
            ], 403);
        }

        // Check tenant is active
        $tenant = Tenant::find($tenantId);
        if (!$tenant || !$tenant->is_active) {
            return response()->json([
                'message' => 'This business is inactive.',
            ], 403);
        }

        // Update user's current tenant context
        $user->tenant_id = $tenantId;
        $user->save();

        // Update membership last accessed
        $membership->touchLastAccessed();

        // Issue new token with updated tenant context
        auth('api')->invalidate(); // Invalidate old token
        $token = auth('api')->login($user);

        return response()->json([
            'message' => 'Switched to ' . $tenant->business_name . ' successfully.',
            'current_business' => [
                'id' => $tenant->id,
                'business_name' => $tenant->business_name,
                'business_type' => $tenant->business_type,
                'subscription_tier' => $tenant->subscription_tier,
                'role' => $membership->role,
                'is_owner' => $membership->is_owner,
            ],
            'user' => $this->userResponse($user),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) auth('api')->factory()->getTTL() * 60,
        ]);
    }

    /**
     * Get list of businesses/tenants the user belongs to.
     */
    public function myBusinesses(): JsonResponse
    {
        $user = auth('api')->user();

        $memberships = $user->tenant_memberships()
            ->where('is_active', true)
            ->where('status', UserTenant::STATUS_ACTIVE)
            ->with('tenant')
            ->get()
            ->filter(fn($m) => $m->tenant && $m->tenant->is_active);

        $businesses = $memberships->map(function ($membership) use ($user) {
            return [
                'id' => $membership->tenant->id,
                'business_name' => $membership->tenant->business_name,
                'business_type' => $membership->tenant->business_type,
                'subscription_tier' => $membership->tenant->subscription_tier,
                'phone_number' => $membership->tenant->phone_number,
                'role' => $membership->role,
                'is_owner' => $membership->is_owner,
                'is_primary' => $membership->is_primary,
                'is_current' => $membership->tenant_id === $user->tenant_id,
                'job_title' => $membership->job_title,
                'joined_at' => $membership->joined_at?->toISOString(),
                'last_accessed_at' => $membership->last_accessed_at?->toISOString(),
            ];
        })->values();

        // Include legacy tenant if no memberships exist
        if ($businesses->isEmpty() && $user->tenant) {
            $businesses = collect([[
                'id' => $user->tenant->id,
                'business_name' => $user->tenant->business_name,
                'business_type' => $user->tenant->business_type,
                'subscription_tier' => $user->tenant->subscription_tier,
                'phone_number' => $user->tenant->phone_number,
                'role' => $user->role,
                'is_owner' => $user->role === 'owner',
                'is_primary' => true,
                'is_current' => true,
                'job_title' => null,
                'joined_at' => $user->created_at?->toISOString(),
                'last_accessed_at' => $user->last_login_at?->toISOString(),
            ]]);
        }

        return response()->json([
            'count' => $businesses->count(),
            'current_business_id' => $user->tenant_id,
            'businesses' => $businesses,
        ]);
    }

    /**
     * Add a new business for the logged-in user.
     * Creates a new tenant with the current user as owner.
     */
    public function addBusiness(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['nullable', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'max:20', 'unique:tenants,phone_number'],
            'email' => ['nullable', 'email', 'max:255'],
            'set_as_primary' => ['nullable', 'boolean'],
        ], [
            'phone_number.unique' => 'A business with this phone number is already registered.',
        ]);

        $user = auth('api')->user();

        DB::beginTransaction();
        try {
            // Create the new tenant
            $tenant = Tenant::create([
                'business_name' => $validated['business_name'],
                'business_type' => $validated['business_type'] ?? null,
                'phone_number' => $validated['phone_number'],
                'email' => $validated['email'] ?? $user->email,
                'subscription_tier' => 'FREE',
                'is_active' => true,
                'sync_status' => 'synced',
            ]);

            // Check if this should be primary
            $isPrimary = $request->boolean('set_as_primary', false);
            if ($isPrimary) {
                // Remove primary flag from other memberships
                UserTenant::where('user_id', $user->id)->update(['is_primary' => false]);
            }

            // Create the user-tenant membership
            $membership = UserTenant::create([
                'user_id' => $user->id,
                'tenant_id' => $tenant->id,
                'role' => UserTenant::ROLE_OWNER,
                'is_owner' => true,
                'is_primary' => $isPrimary,
                'is_active' => true,
                'status' => UserTenant::STATUS_ACTIVE,
                'job_title' => 'Business Owner',
                'joined_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Business created successfully.',
                'business' => [
                    'id' => $tenant->id,
                    'business_name' => $tenant->business_name,
                    'business_type' => $tenant->business_type,
                    'phone_number' => $tenant->phone_number,
                    'email' => $tenant->email,
                    'subscription_tier' => $tenant->subscription_tier,
                    'role' => $membership->role,
                    'is_owner' => true,
                    'is_primary' => $membership->is_primary,
                ],
                'hint' => 'Use POST /auth/switch-tenant to switch to this business.',
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create business.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Set a business as primary.
     */
    public function setPrimaryBusiness(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'uuid', 'exists:tenants,id'],
        ]);

        $user = auth('api')->user();

        $membership = $user->getMembershipForTenant($validated['tenant_id']);

        if (!$membership || !$membership->isActiveInTenant()) {
            return response()->json([
                'message' => 'You do not have access to this business.',
            ], 403);
        }

        $membership->setAsPrimary();

        return response()->json([
            'message' => 'Primary business updated successfully.',
            'primary_business' => [
                'id' => $membership->tenant->id,
                'business_name' => $membership->tenant->business_name,
            ],
        ]);
    }

    /**
     * Log the user out (invalidate the token).
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Successfully logged out']);
    }

    /**
     * Refresh the current JWT.
     */
    public function refresh(): JsonResponse
    {
        $token = auth('api')->refresh();

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) auth('api')->factory()->getTTL() * 60,
        ]);
    }

    /**
     * Get the authenticated user with their current business context.
     */
    public function me(): JsonResponse
    {
        $user = auth('api')->user();
        $user?->load(['tenant', 'tenant_memberships.tenant']);

        $response = $this->userResponse($user);

        // Include business count
        $activeMemberships = $user->tenant_memberships
            ->filter(fn($m) => $m->is_active && $m->status === 'active' && $m->tenant?->is_active);

        $response['business_count'] = max(1, $activeMemberships->count());
        $response['has_multiple_businesses'] = $response['business_count'] > 1;

        // Current tenant membership info
        if ($user->tenant_id) {
            $currentMembership = $user->getMembershipForTenant($user->tenant_id);
            if ($currentMembership) {
                $response['current_role'] = $currentMembership->role;
                $response['is_owner'] = $currentMembership->is_owner;
                $response['job_title'] = $currentMembership->job_title;
            }
        }

        return response()->json($response);
    }

    /**
     * Safe user payload (no password, pin_code, etc.).
     */
    protected function userResponse(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        $data = [
            'id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'store_id' => $user->store_id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone_number' => $user->phone_number,
            'full_name' => $user->full_name,
            'role' => $user->role,
            'effective_role' => $user->effective_role, // Role in current tenant context
            'is_active' => $user->is_active,
            'status' => $user->status,
        ];

        if ($user->relationLoaded('tenant') || $user->tenant_id) {
            $data['tenant'] = $user->tenant ? [
                'id' => $user->tenant->id,
                'business_name' => $user->tenant->business_name,
                'subscription_tier' => $user->tenant->subscription_tier,
            ] : null;
        }

        return $data;
    }

    /**
     * Get available roles for tenant membership.
     */
    public function roles(): JsonResponse
    {
        return response()->json([
            'roles' => UserTenant::getRoles(),
            'role_hierarchy' => [
                'owner' => 'Full access - Business owner',
                'admin' => 'Full access except ownership transfer',
                'manager' => 'Branch/department management',
                'cashier' => 'Sales and customer operations',
                'staff' => 'Limited access based on permissions',
            ],
        ]);
    }
}
