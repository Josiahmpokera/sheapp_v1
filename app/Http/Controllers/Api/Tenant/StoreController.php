<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use App\Models\UserStoreAccess;
use App\Services\StoreAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    protected StoreAccessService $storeAccessService;

    public function __construct(StoreAccessService $storeAccessService)
    {
        $this->storeAccessService = $storeAccessService;
    }

    /**
     * List all stores for the current tenant.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'is_active' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $tenantId = $request->user()->tenant_id;

        $query = Store::where('tenant_id', $tenantId)
            ->withCount(['sales', 'inventories', 'users']);

        if ($request->has('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('store_name', 'like', "%{$search}%")
                    ->orWhere('store_code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('region')) {
            $query->where('region', $request->region);
        }

        $perPage = $request->integer('per_page', 15);
        $stores = $query->orderBy('is_primary', 'desc')
            ->orderBy('store_name', 'asc')
            ->paginate($perPage);

        return response()->json($stores);
    }

    /**
     * Create a new store.
     */
    public function store(Request $request): JsonResponse
    {
        $admin = $request->user();
        $tenantId = $admin->tenant_id;

        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'store_code' => ['nullable', 'string', 'max:50', 'unique:stores,store_code'],
            'address' => ['nullable', 'string', 'max:500'],
            'region' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'gps_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $store = DB::transaction(function () use ($validated, $tenantId, $admin) {
            // Generate store code if not provided
            if (empty($validated['store_code'])) {
                $validated['store_code'] = $this->generateStoreCode($tenantId);
            }

            // If setting as primary, unset other primaries
            if ($validated['is_primary'] ?? false) {
                Store::where('tenant_id', $tenantId)->update(['is_primary' => false]);
            }

            $store = Store::create([
                'tenant_id' => $tenantId,
                'store_name' => $validated['store_name'],
                'store_code' => $validated['store_code'],
                'address' => $validated['address'] ?? null,
                'region' => $validated['region'] ?? null,
                'district' => $validated['district'] ?? null,
                'phone_number' => $validated['phone_number'] ?? null,
                'gps_latitude' => $validated['gps_latitude'] ?? null,
                'gps_longitude' => $validated['gps_longitude'] ?? null,
                'is_primary' => $validated['is_primary'] ?? false,
                'is_active' => true,
            ]);

            // Grant full access to the creator
            $this->storeAccessService->grantStoreAccess(
                $admin,
                $store->id,
                UserStoreAccess::ACCESS_FULL,
                $admin->id
            );

            return $store;
        });

        return response()->json([
            'message' => 'Store created successfully.',
            'store' => $this->formatStoreResponse($store),
        ], 201);
    }

    /**
     * Get store details.
     */
    public function show(Request $request, Store $store): JsonResponse
    {
        if ($store->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $store->loadCount(['sales', 'inventories', 'users']);

        return response()->json($this->formatStoreResponse($store, true));
    }

    /**
     * Update store details.
     */
    public function update(Request $request, Store $store): JsonResponse
    {
        $admin = $request->user();

        if ($store->tenant_id !== $admin->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'store_name' => ['sometimes', 'string', 'max:255'],
            'store_code' => ['sometimes', 'string', 'max:50', Rule::unique('stores', 'store_code')->ignore($store->id)],
            'address' => ['nullable', 'string', 'max:500'],
            'region' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'gps_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $store->update($validated);

        return response()->json([
            'message' => 'Store updated successfully.',
            'store' => $this->formatStoreResponse($store),
        ]);
    }

    /**
     * Set a store as primary.
     */
    public function setPrimary(Request $request, Store $store): JsonResponse
    {
        $admin = $request->user();

        if ($store->tenant_id !== $admin->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        DB::transaction(function () use ($store, $admin) {
            // Unset all other primaries
            Store::where('tenant_id', $admin->tenant_id)
                ->where('id', '!=', $store->id)
                ->update(['is_primary' => false]);

            // Set this store as primary
            $store->update(['is_primary' => true]);
        });

        return response()->json([
            'message' => 'Store set as primary successfully.',
            'store' => $this->formatStoreResponse($store),
        ]);
    }

    /**
     * Deactivate a store.
     */
    public function deactivate(Request $request, Store $store): JsonResponse
    {
        $admin = $request->user();

        if ($store->tenant_id !== $admin->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        if ($store->is_primary) {
            return response()->json([
                'message' => 'Cannot deactivate the primary store. Set another store as primary first.',
            ], 422);
        }

        $store->update(['is_active' => false]);

        return response()->json([
            'message' => 'Store deactivated successfully.',
            'store' => $this->formatStoreResponse($store),
        ]);
    }

    /**
     * Activate a store.
     */
    public function activate(Request $request, Store $store): JsonResponse
    {
        if ($store->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $store->update(['is_active' => true]);

        return response()->json([
            'message' => 'Store activated successfully.',
            'store' => $this->formatStoreResponse($store),
        ]);
    }

    /**
     * Get store access levels.
     */
    public function accessLevels(): JsonResponse
    {
        return response()->json([
            'access_levels' => $this->storeAccessService->getAccessLevels(),
        ]);
    }

    /**
     * Get users with access to a store.
     */
    public function getStoreUsers(Request $request, Store $store): JsonResponse
    {
        if ($store->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $accessRecords = UserStoreAccess::forStore($store->id)
            ->with('user:id,name,email,role,is_active')
            ->get();

        // Also include admins (who have implicit access)
        $admins = User::where('tenant_id', $store->tenant_id)
            ->where('role', 'admin')
            ->where('is_active', true)
            ->get(['id', 'name', 'email', 'role', 'is_active']);

        return response()->json([
            'store' => [
                'id' => $store->id,
                'store_name' => $store->store_name,
            ],
            'explicit_access' => $accessRecords->map(fn ($access) => [
                'user_id' => $access->user_id,
                'name' => $access->user->name,
                'email' => $access->user->email,
                'role' => $access->user->role,
                'access_level' => $access->access_level,
                'is_primary' => $access->is_primary,
                'valid_until' => $access->valid_until,
                'is_active' => $access->is_active && $access->user->is_active,
            ]),
            'admins_with_implicit_access' => $admins->map(fn ($admin) => [
                'user_id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role,
                'access_level' => UserStoreAccess::ACCESS_FULL,
                'note' => 'Admins have implicit full access to all stores',
            ]),
        ]);
    }

    /**
     * Grant store access to a user.
     */
    public function grantAccess(Request $request, Store $store): JsonResponse
    {
        $admin = $request->user();

        if ($store->tenant_id !== $admin->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'access_level' => ['required', 'string', Rule::in(UserStoreAccess::ACCESS_LEVELS)],
            'is_primary' => ['nullable', 'boolean'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after:valid_from'],
            'permissions_override' => ['nullable', 'array'],
            'permissions_override.grant' => ['nullable', 'array'],
            'permissions_override.grant.*' => ['string'],
            'permissions_override.revoke' => ['nullable', 'array'],
            'permissions_override.revoke.*' => ['string'],
        ]);

        // Verify user belongs to same tenant
        $user = User::where('id', $validated['user_id'])
            ->where('tenant_id', $admin->tenant_id)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'User not found in this tenant.'], 422);
        }

        // Admins don't need explicit access
        if ($user->role === 'admin') {
            return response()->json([
                'message' => 'Admins have implicit full access to all stores. No explicit grant needed.',
            ], 422);
        }

        $access = $this->storeAccessService->grantStoreAccess(
            $user,
            $store->id,
            $validated['access_level'],
            $admin->id,
            [
                'is_primary' => $validated['is_primary'] ?? false,
                'valid_from' => $validated['valid_from'] ?? null,
                'valid_until' => $validated['valid_until'] ?? null,
                'permissions_override' => $validated['permissions_override'] ?? null,
            ]
        );

        return response()->json([
            'message' => 'Store access granted successfully.',
            'access' => [
                'user_id' => $access->user_id,
                'store_id' => $access->store_id,
                'access_level' => $access->access_level,
                'is_primary' => $access->is_primary,
                'valid_from' => $access->valid_from,
                'valid_until' => $access->valid_until,
                'effective_permissions' => $access->getEffectivePermissions(),
            ],
        ]);
    }

    /**
     * Update user's store access.
     */
    public function updateAccess(Request $request, Store $store, User $user): JsonResponse
    {
        $admin = $request->user();

        if ($store->tenant_id !== $admin->tenant_id || $user->tenant_id !== $admin->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'access_level' => ['sometimes', 'string', Rule::in(UserStoreAccess::ACCESS_LEVELS)],
            'is_primary' => ['nullable', 'boolean'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
            'permissions_override' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $access = $this->storeAccessService->updateStoreAccess(
            $user,
            $store->id,
            $validated,
            $admin->id
        );

        if (!$access) {
            return response()->json(['message' => 'User does not have access to this store.'], 404);
        }

        return response()->json([
            'message' => 'Store access updated successfully.',
            'access' => [
                'user_id' => $access->user_id,
                'store_id' => $access->store_id,
                'access_level' => $access->access_level,
                'is_primary' => $access->is_primary,
                'is_active' => $access->is_active,
                'effective_permissions' => $access->getEffectivePermissions(),
            ],
        ]);
    }

    /**
     * Revoke user's store access.
     */
    public function revokeAccess(Request $request, Store $store, User $user): JsonResponse
    {
        $admin = $request->user();

        if ($store->tenant_id !== $admin->tenant_id || $user->tenant_id !== $admin->tenant_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $revoked = $this->storeAccessService->revokeStoreAccess($user, $store->id);

        if (!$revoked) {
            return response()->json(['message' => 'User does not have explicit access to this store.'], 404);
        }

        return response()->json([
            'message' => 'Store access revoked successfully.',
        ]);
    }

    /**
     * Get stores the current user has access to.
     */
    public function myStores(Request $request): JsonResponse
    {
        $user = $request->user();
        $stores = $this->storeAccessService->getUserAccessibleStores($user);

        // Get access details for non-admins
        $accessMap = [];
        if ($user->role !== 'admin') {
            $accessRecords = UserStoreAccess::forUser($user->id)
                ->activeAndValid()
                ->get()
                ->keyBy('store_id');
            $accessMap = $accessRecords;
        }

        return response()->json([
            'stores' => $stores->map(fn ($store) => [
                'id' => $store->id,
                'store_name' => $store->store_name,
                'store_code' => $store->store_code,
                'address' => $store->address,
                'is_primary' => $store->is_primary,
                'is_active' => $store->is_active,
                'access_level' => $user->role === 'admin' 
                    ? UserStoreAccess::ACCESS_FULL 
                    : ($accessMap[$store->id]->access_level ?? null),
                'is_my_primary' => $user->role === 'admin'
                    ? $store->is_primary
                    : ($accessMap[$store->id]->is_primary ?? false),
            ]),
            'total_count' => $stores->count(),
        ]);
    }

    /**
     * Generate unique store code.
     */
    protected function generateStoreCode(string $tenantId): string
    {
        $count = Store::where('tenant_id', $tenantId)->count() + 1;
        $code = 'STORE-' . str_pad($count, 3, '0', STR_PAD_LEFT);

        // Ensure uniqueness
        while (Store::where('store_code', $code)->exists()) {
            $count++;
            $code = 'STORE-' . str_pad($count, 3, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    /**
     * Format store response.
     */
    protected function formatStoreResponse(Store $store, bool $detailed = false): array
    {
        $response = [
            'id' => $store->id,
            'tenant_id' => $store->tenant_id,
            'store_name' => $store->store_name,
            'store_code' => $store->store_code,
            'address' => $store->address,
            'region' => $store->region,
            'district' => $store->district,
            'phone_number' => $store->phone_number,
            'gps_latitude' => $store->gps_latitude,
            'gps_longitude' => $store->gps_longitude,
            'is_primary' => $store->is_primary,
            'is_active' => $store->is_active,
            'last_sync_at' => $store->last_sync_at,
            'created_at' => $store->created_at,
            'updated_at' => $store->updated_at,
        ];

        if ($detailed) {
            $response['sales_count'] = $store->sales_count ?? 0;
            $response['inventories_count'] = $store->inventories_count ?? 0;
            $response['users_count'] = $store->users_count ?? 0;
        }

        return $response;
    }
}
