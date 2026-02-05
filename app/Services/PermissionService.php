<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserPermission;
use App\Models\UserTenant;

class PermissionService
{
    /**
     * Get all available permissions from config.
     */
    public function getAllPermissions(): array
    {
        return config('permissions.permissions', []);
    }

    /**
     * Get permissions grouped by module.
     */
    public function getPermissionsByModule(): array
    {
        $permissions = $this->getAllPermissions();
        $grouped = [];

        foreach ($permissions as $key => $data) {
            $module = $data['module'] ?? 'other';
            if (!isset($grouped[$module])) {
                $grouped[$module] = [
                    'name' => config("permissions.modules.{$module}", ucfirst($module)),
                    'permissions' => [],
                ];
            }
            $grouped[$module]['permissions'][$key] = [
                'key' => $key,
                'label' => $data['label'],
                'description' => $data['description'],
            ];
        }

        return $grouped;
    }

    /**
     * Get all permission keys.
     */
    public function getAllPermissionKeys(): array
    {
        return array_keys($this->getAllPermissions());
    }

    /**
     * Check if a permission key is valid.
     */
    public function isValidPermission(string $key): bool
    {
        return array_key_exists($key, $this->getAllPermissions());
    }

    /**
     * Validate multiple permission keys.
     *
     * @return array Invalid permission keys
     */
    public function validatePermissions(array $keys): array
    {
        $invalid = [];
        foreach ($keys as $key) {
            if (!$this->isValidPermission($key)) {
                $invalid[] = $key;
            }
        }
        return $invalid;
    }

    /**
     * Get a user's granted permissions for a specific tenant.
     * If no tenant specified, uses user's current tenant_id.
     */
    public function getUserPermissions(User $user, ?string $tenantId = null): array
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        
        return $user->user_permissions()
            ->where(function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId)
                      ->orWhereNull('tenant_id'); // Legacy permissions without tenant_id
            })
            ->pluck('permission_key')
            ->toArray();
    }

    /**
     * Get a user's permissions with full details for a specific tenant.
     */
    public function getUserPermissionsDetailed(User $user, ?string $tenantId = null): array
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        $allPermissions = $this->getAllPermissions();
        
        $userPermissions = $user->user_permissions()
            ->where(function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId)
                      ->orWhereNull('tenant_id');
            })
            ->get();
        
        $result = [];

        foreach ($userPermissions as $up) {
            $permData = $allPermissions[$up->permission_key] ?? null;
            $result[] = [
                'key' => $up->permission_key,
                'label' => $permData['label'] ?? $up->permission_key,
                'description' => $permData['description'] ?? '',
                'module' => $permData['module'] ?? 'other',
                'tenant_id' => $up->tenant_id,
                'granted_at' => $up->granted_at,
                'granted_by' => $up->granted_by,
            ];
        }

        return $result;
    }

    /**
     * Grant permissions to a user for a specific tenant.
     *
     * @return array Permissions actually granted (excluding already existing)
     */
    public function grantPermissions(User $user, array $permissionKeys, ?int $grantedBy = null, ?string $tenantId = null): array
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        $existing = $this->getUserPermissions($user, $tenantId);
        $granted = [];

        foreach ($permissionKeys as $key) {
            if (!in_array($key, $existing) && $this->isValidPermission($key)) {
                UserPermission::create([
                    'user_id' => $user->id,
                    'tenant_id' => $tenantId,
                    'permission_key' => $key,
                    'granted_at' => now(),
                    'granted_by' => $grantedBy,
                ]);
                $granted[] = $key;
            }
        }

        return $granted;
    }

    /**
     * Revoke permissions from a user for a specific tenant.
     *
     * @return array Permissions actually revoked
     */
    public function revokePermissions(User $user, array $permissionKeys, ?string $tenantId = null): array
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        $revoked = [];

        foreach ($permissionKeys as $key) {
            $deleted = $user->user_permissions()
                ->where('permission_key', $key)
                ->where(function ($query) use ($tenantId) {
                    $query->where('tenant_id', $tenantId)
                          ->orWhereNull('tenant_id');
                })
                ->delete();
            
            if ($deleted > 0) {
                $revoked[] = $key;
            }
        }

        return $revoked;
    }

    /**
     * Revoke all permissions from a user for a specific tenant.
     */
    public function revokeAllPermissions(User $user, ?string $tenantId = null): int
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        
        return $user->user_permissions()
            ->where(function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId)
                      ->orWhereNull('tenant_id');
            })
            ->delete();
    }

    /**
     * Set exact permissions for a user in a specific tenant (revoke all, then grant specified).
     */
    public function setPermissions(User $user, array $permissionKeys, ?int $grantedBy = null, ?string $tenantId = null): void
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        $this->revokeAllPermissions($user, $tenantId);
        $this->grantPermissions($user, $permissionKeys, $grantedBy, $tenantId);
    }

    /**
     * Grant default permissions based on role for a specific tenant.
     */
    public function grantRoleDefaults(User $user, ?int $grantedBy = null, ?string $role = null, ?string $tenantId = null): array
    {
        $role = $role ?? $user->role;
        $tenantId = $tenantId ?? $user->tenant_id;
        
        // Check if user has a tenant membership with a different role
        if ($tenantId) {
            $membership = $user->getMembershipForTenant($tenantId);
            if ($membership) {
                $role = $membership->role;
            }
        }
        
        $defaults = config("permissions.role_defaults.{$role}", []);

        if ($defaults === '*') {
            $defaults = $this->getAllPermissionKeys();
        }

        return $this->grantPermissions($user, $defaults, $grantedBy, $tenantId);
    }

    /**
     * Check if user has a specific permission in the current or specified tenant.
     */
    public function userHasPermission(User $user, string $permissionKey, ?string $tenantId = null): bool
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        
        // Check tenant membership role first
        $membership = $user->getMembershipForTenant($tenantId);
        $effectiveRole = $membership?->role ?? $user->role;
        
        // Owners and admins have all permissions
        if (in_array($effectiveRole, ['owner', 'admin'])) {
            return true;
        }

        return $user->user_permissions()
            ->where('permission_key', $permissionKey)
            ->where(function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId)
                      ->orWhereNull('tenant_id');
            })
            ->exists();
    }

    /**
     * Check if user has any of the given permissions.
     */
    public function userHasAnyPermission(User $user, array $permissionKeys, ?string $tenantId = null): bool
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        
        $membership = $user->getMembershipForTenant($tenantId);
        $effectiveRole = $membership?->role ?? $user->role;
        
        if (in_array($effectiveRole, ['owner', 'admin'])) {
            return true;
        }

        return $user->user_permissions()
            ->whereIn('permission_key', $permissionKeys)
            ->where(function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId)
                      ->orWhereNull('tenant_id');
            })
            ->exists();
    }

    /**
     * Check if user has all of the given permissions.
     */
    public function userHasAllPermissions(User $user, array $permissionKeys, ?string $tenantId = null): bool
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        
        $membership = $user->getMembershipForTenant($tenantId);
        $effectiveRole = $membership?->role ?? $user->role;
        
        if (in_array($effectiveRole, ['owner', 'admin'])) {
            return true;
        }

        $userPerms = $this->getUserPermissions($user, $tenantId);
        foreach ($permissionKeys as $key) {
            if (!in_array($key, $userPerms)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Get effective permissions for a user in a tenant.
     * Combines role-based defaults with explicit grants.
     */
    public function getEffectivePermissions(User $user, ?string $tenantId = null): array
    {
        $tenantId = $tenantId ?? $user->tenant_id;
        
        // Get membership role
        $membership = $user->getMembershipForTenant($tenantId);
        $role = $membership?->role ?? $user->role;
        
        // If owner/admin, return all permissions
        if (in_array($role, ['owner', 'admin'])) {
            return $this->getAllPermissionKeys();
        }
        
        // Get role defaults
        $roleDefaults = config("permissions.role_defaults.{$role}", []);
        if ($roleDefaults === '*') {
            return $this->getAllPermissionKeys();
        }
        
        // Get explicit grants
        $explicitGrants = $this->getUserPermissions($user, $tenantId);
        
        // Merge and dedupe
        return array_unique(array_merge($roleDefaults, $explicitGrants));
    }
}
