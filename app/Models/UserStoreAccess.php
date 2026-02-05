<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class UserStoreAccess
 * 
 * Controls shop-level permissions for users across multiple stores.
 * 
 * @property string $id
 * @property int $user_id
 * @property string $store_id
 * @property string $access_level
 * @property array|null $permissions_override
 * @property bool $is_primary
 * @property Carbon|null $valid_from
 * @property Carbon|null $valid_until
 * @property int|null $granted_by
 * @property Carbon $granted_at
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User $user
 * @property Store $store
 * @property User|null $grantedByUser
 *
 * @package App\Models
 */
class UserStoreAccess extends Model
{
    use HasUuids;

    protected $table = 'user_store_access';
    public $incrementing = false;
    protected $keyType = 'string';

    /**
     * Access level constants
     */
    public const ACCESS_VIEW_ONLY = 'view_only';
    public const ACCESS_OPERATE = 'operate';
    public const ACCESS_MANAGE = 'manage';
    public const ACCESS_FULL = 'full_access';

    /**
     * Access levels in order of privilege
     */
    public const ACCESS_LEVELS = [
        self::ACCESS_VIEW_ONLY,
        self::ACCESS_OPERATE,
        self::ACCESS_MANAGE,
        self::ACCESS_FULL,
    ];

    /**
     * Permissions available for each access level
     */
    public const LEVEL_PERMISSIONS = [
        self::ACCESS_VIEW_ONLY => [
            'dashboard.view',
            'reports.view',
            'inventory.view',
            'sales.view',
        ],
        self::ACCESS_OPERATE => [
            'dashboard.view',
            'reports.view',
            'inventory.view',
            'sales.view',
            'sales.create',
            'customers.view',
            'customers.create',
            'cash.view',
        ],
        self::ACCESS_MANAGE => [
            'dashboard.view',
            'reports.view',
            'reports.export',
            'inventory.view',
            'inventory.adjust',
            'inventory.transfer',
            'sales.view',
            'sales.create',
            'sales.void',
            'sales.refund',
            'sales.discount',
            'customers.view',
            'customers.create',
            'customers.edit',
            'products.view',
            'products.create',
            'products.edit',
            'expenses.view',
            'expenses.create',
            'cash.view',
            'cash.manage',
            'staff.view',
        ],
        self::ACCESS_FULL => [
            '*', // All permissions
        ],
    ];

    protected $casts = [
        'permissions_override' => 'array',
        'is_primary' => 'bool',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'granted_at' => 'datetime',
        'is_active' => 'bool',
        'user_id' => 'int',
        'granted_by' => 'int',
    ];

    protected $fillable = [
        'user_id',
        'store_id',
        'access_level',
        'permissions_override',
        'is_primary',
        'valid_from',
        'valid_until',
        'granted_by',
        'granted_at',
        'is_active',
    ];

    /**
     * User who has this access
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Store this access is for
     */
    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * User who granted this access
     */
    public function grantedByUser()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    /**
     * Check if access is currently valid
     */
    public function isCurrentlyValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();

        if ($this->valid_from && $now->lt($this->valid_from)) {
            return false;
        }

        if ($this->valid_until && $now->gt($this->valid_until)) {
            return false;
        }

        return true;
    }

    /**
     * Get effective permissions for this access
     */
    public function getEffectivePermissions(): array
    {
        $levelPermissions = self::LEVEL_PERMISSIONS[$this->access_level] ?? [];
        
        // If full access, return wildcard
        if (in_array('*', $levelPermissions)) {
            return ['*'];
        }

        $permissions = $levelPermissions;

        // Apply overrides
        if ($this->permissions_override) {
            $grant = $this->permissions_override['grant'] ?? [];
            $revoke = $this->permissions_override['revoke'] ?? [];

            // Add granted permissions
            $permissions = array_unique(array_merge($permissions, $grant));
            
            // Remove revoked permissions
            $permissions = array_diff($permissions, $revoke);
        }

        return array_values($permissions);
    }

    /**
     * Check if this access grants a specific permission
     */
    public function hasPermission(string $permission): bool
    {
        $permissions = $this->getEffectivePermissions();
        
        // Check for wildcard
        if (in_array('*', $permissions)) {
            return true;
        }

        return in_array($permission, $permissions);
    }

    /**
     * Scope for active and valid access records
     */
    public function scopeActiveAndValid($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_from')
                    ->orWhere('valid_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('valid_until')
                    ->orWhere('valid_until', '>=', now());
            });
    }

    /**
     * Scope for a specific user
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for a specific store
     */
    public function scopeForStore($query, string $storeId)
    {
        return $query->where('store_id', $storeId);
    }
}
