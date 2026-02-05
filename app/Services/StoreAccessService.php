<?php

namespace App\Services;

use App\Models\Store;
use App\Models\User;
use App\Models\UserStoreAccess;
use Illuminate\Support\Collection;

class StoreAccessService
{
    /**
     * Get all stores a user has access to
     */
    public function getUserAccessibleStores(User $user): Collection
    {
        // Admins have access to all tenant stores
        if ($user->role === 'admin') {
            return Store::where('tenant_id', $user->tenant_id)
                ->where('is_active', true)
                ->get();
        }

        // Other users get explicitly granted access
        $storeIds = UserStoreAccess::forUser($user->id)
            ->activeAndValid()
            ->pluck('store_id');

        return Store::whereIn('id', $storeIds)
            ->where('is_active', true)
            ->get();
    }

    /**
     * Get user's store access records
     */
    public function getUserStoreAccessRecords(User $user): Collection
    {
        return UserStoreAccess::forUser($user->id)
            ->activeAndValid()
            ->with('store:id,store_name,store_code,is_primary')
            ->get();
    }

    /**
     * Check if user has access to a specific store
     */
    public function userHasStoreAccess(User $user, string $storeId): bool
    {
        // Verify store belongs to same tenant
        $store = Store::where('id', $storeId)
            ->where('tenant_id', $user->tenant_id)
            ->first();

        if (!$store) {
            return false;
        }

        // Admins have access to all tenant stores
        if ($user->role === 'admin') {
            return true;
        }

        // Check explicit access
        return UserStoreAccess::forUser($user->id)
            ->forStore($storeId)
            ->activeAndValid()
            ->exists();
    }

    /**
     * Check if user has a specific permission at a store
     */
    public function userHasStorePermission(User $user, string $storeId, string $permission): bool
    {
        // Admins have all permissions
        if ($user->role === 'admin') {
            return true;
        }

        $access = UserStoreAccess::forUser($user->id)
            ->forStore($storeId)
            ->activeAndValid()
            ->first();

        if (!$access) {
            return false;
        }

        return $access->hasPermission($permission);
    }

    /**
     * Get user's access level at a specific store
     */
    public function getUserStoreAccessLevel(User $user, string $storeId): ?string
    {
        // Admins have full access
        if ($user->role === 'admin') {
            return UserStoreAccess::ACCESS_FULL;
        }

        $access = UserStoreAccess::forUser($user->id)
            ->forStore($storeId)
            ->activeAndValid()
            ->first();

        return $access?->access_level;
    }

    /**
     * Grant store access to a user
     */
    public function grantStoreAccess(
        User $user,
        string $storeId,
        string $accessLevel,
        ?int $grantedBy = null,
        array $options = []
    ): UserStoreAccess {
        // Check if access already exists
        $existing = UserStoreAccess::forUser($user->id)
            ->forStore($storeId)
            ->first();

        if ($existing) {
            // Update existing access
            $existing->update([
                'access_level' => $accessLevel,
                'permissions_override' => $options['permissions_override'] ?? null,
                'is_primary' => $options['is_primary'] ?? $existing->is_primary,
                'valid_from' => $options['valid_from'] ?? $existing->valid_from,
                'valid_until' => $options['valid_until'] ?? $existing->valid_until,
                'granted_by' => $grantedBy,
                'granted_at' => now(),
                'is_active' => true,
            ]);
            return $existing->fresh();
        }

        // Create new access
        return UserStoreAccess::create([
            'user_id' => $user->id,
            'store_id' => $storeId,
            'access_level' => $accessLevel,
            'permissions_override' => $options['permissions_override'] ?? null,
            'is_primary' => $options['is_primary'] ?? false,
            'valid_from' => $options['valid_from'] ?? null,
            'valid_until' => $options['valid_until'] ?? null,
            'granted_by' => $grantedBy,
            'granted_at' => now(),
            'is_active' => true,
        ]);
    }

    /**
     * Update user's store access level
     */
    public function updateStoreAccess(
        User $user,
        string $storeId,
        array $updates,
        ?int $updatedBy = null
    ): ?UserStoreAccess {
        $access = UserStoreAccess::forUser($user->id)
            ->forStore($storeId)
            ->first();

        if (!$access) {
            return null;
        }

        $allowedUpdates = [
            'access_level',
            'permissions_override',
            'is_primary',
            'valid_from',
            'valid_until',
            'is_active',
        ];

        $filteredUpdates = array_intersect_key($updates, array_flip($allowedUpdates));
        
        if (isset($filteredUpdates['access_level']) || isset($filteredUpdates['permissions_override'])) {
            $filteredUpdates['granted_by'] = $updatedBy;
            $filteredUpdates['granted_at'] = now();
        }

        $access->update($filteredUpdates);
        return $access->fresh();
    }

    /**
     * Revoke store access from a user
     */
    public function revokeStoreAccess(User $user, string $storeId): bool
    {
        return UserStoreAccess::forUser($user->id)
            ->forStore($storeId)
            ->delete() > 0;
    }

    /**
     * Revoke all store access from a user
     */
    public function revokeAllStoreAccess(User $user): int
    {
        return UserStoreAccess::forUser($user->id)->delete();
    }

    /**
     * Set user's primary store
     */
    public function setPrimaryStore(User $user, string $storeId): bool
    {
        // Remove primary flag from all other stores
        UserStoreAccess::forUser($user->id)
            ->where('store_id', '!=', $storeId)
            ->update(['is_primary' => false]);

        // Set primary flag for the specified store
        $updated = UserStoreAccess::forUser($user->id)
            ->forStore($storeId)
            ->update(['is_primary' => true]);

        return $updated > 0;
    }

    /**
     * Get user's primary store
     */
    public function getUserPrimaryStore(User $user): ?Store
    {
        $access = UserStoreAccess::forUser($user->id)
            ->where('is_primary', true)
            ->activeAndValid()
            ->first();

        return $access?->store;
    }

    /**
     * Get all users with access to a specific store
     */
    public function getStoreUsers(string $storeId): Collection
    {
        return UserStoreAccess::forStore($storeId)
            ->activeAndValid()
            ->with('user:id,name,email,role,is_active')
            ->get();
    }

    /**
     * Get access summary for a store
     */
    public function getStoreAccessSummary(string $storeId): array
    {
        $accessRecords = UserStoreAccess::forStore($storeId)
            ->activeAndValid()
            ->with('user:id,name,role')
            ->get();

        return [
            'total_users' => $accessRecords->count(),
            'by_access_level' => $accessRecords->groupBy('access_level')
                ->map(fn ($items) => $items->count()),
            'users' => $accessRecords->map(fn ($access) => [
                'user_id' => $access->user_id,
                'name' => $access->user->name,
                'role' => $access->user->role,
                'access_level' => $access->access_level,
                'is_primary' => $access->is_primary,
            ]),
        ];
    }

    /**
     * Validate access level
     */
    public function isValidAccessLevel(string $level): bool
    {
        return in_array($level, UserStoreAccess::ACCESS_LEVELS);
    }

    /**
     * Get all access levels
     */
    public function getAccessLevels(): array
    {
        return [
            UserStoreAccess::ACCESS_VIEW_ONLY => [
                'label' => 'View Only',
                'description' => 'Can only view store data (dashboard, reports)',
            ],
            UserStoreAccess::ACCESS_OPERATE => [
                'label' => 'Operate',
                'description' => 'Can process sales, view inventory',
            ],
            UserStoreAccess::ACCESS_MANAGE => [
                'label' => 'Manage',
                'description' => 'Can manage inventory, staff, view reports',
            ],
            UserStoreAccess::ACCESS_FULL => [
                'label' => 'Full Access',
                'description' => 'All permissions including settings',
            ],
        ];
    }
}
