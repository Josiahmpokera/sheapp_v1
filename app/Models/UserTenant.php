<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class UserTenant
 * 
 * Represents a user's membership in a tenant/business.
 * Enables multi-business support where one user can belong to multiple businesses.
 * 
 * @property string $id
 * @property int $user_id
 * @property string $tenant_id
 * @property string $role
 * @property bool $is_owner
 * @property bool $is_primary
 * @property bool $is_active
 * @property string $status
 * @property string|null $job_title
 * @property Carbon $joined_at
 * @property Carbon|null $last_accessed_at
 * @property int|null $invited_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User $user
 * @property Tenant $tenant
 * @property User|null $inviter
 *
 * @package App\Models
 */
class UserTenant extends Model
{
    use HasUuids;

    protected $table = 'user_tenants';
    public $incrementing = false;
    protected $keyType = 'string';

    // Roles within a tenant
    const ROLE_OWNER = 'owner';
    const ROLE_ADMIN = 'admin';
    const ROLE_MANAGER = 'manager';
    const ROLE_CASHIER = 'cashier';
    const ROLE_STAFF = 'staff';

    // Statuses
    const STATUS_ACTIVE = 'active';
    const STATUS_SUSPENDED = 'suspended';
    const STATUS_BLOCKED = 'blocked';

    // Role hierarchy (higher number = more access)
    const ROLE_HIERARCHY = [
        self::ROLE_STAFF => 1,
        self::ROLE_CASHIER => 2,
        self::ROLE_MANAGER => 3,
        self::ROLE_ADMIN => 4,
        self::ROLE_OWNER => 5,
    ];

    protected $casts = [
        'is_owner' => 'bool',
        'is_primary' => 'bool',
        'is_active' => 'bool',
        'joined_at' => 'datetime',
        'last_accessed_at' => 'datetime',
    ];

    protected $fillable = [
        'user_id',
        'tenant_id',
        'role',
        'is_owner',
        'is_primary',
        'is_active',
        'status',
        'job_title',
        'joined_at',
        'last_accessed_at',
        'invited_by',
    ];

    // ==================== RELATIONSHIPS ====================

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function inviter()
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    // ==================== ROLE CHECKS ====================

    /**
     * Get available roles
     */
    public static function getRoles(): array
    {
        return [
            self::ROLE_OWNER => 'Owner',
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_MANAGER => 'Manager',
            self::ROLE_CASHIER => 'Cashier',
            self::ROLE_STAFF => 'Staff',
        ];
    }

    /**
     * Check if user is owner of this tenant
     */
    public function isOwner(): bool
    {
        return $this->is_owner || $this->role === self::ROLE_OWNER;
    }

    /**
     * Check if user is admin or higher
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_ADMIN]);
    }

    /**
     * Check if user is manager or higher
     */
    public function isManager(): bool
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_ADMIN, self::ROLE_MANAGER]);
    }

    /**
     * Check if user has at least the given role level
     */
    public function hasRoleLevel(string $minimumRole): bool
    {
        $currentLevel = self::ROLE_HIERARCHY[$this->role] ?? 0;
        $requiredLevel = self::ROLE_HIERARCHY[$minimumRole] ?? 0;

        return $currentLevel >= $requiredLevel;
    }

    // ==================== STATUS CHECKS ====================

    /**
     * Check if membership is active
     */
    public function isActiveInTenant(): bool
    {
        return $this->is_active && $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if membership is suspended
     */
    public function isSuspended(): bool
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    /**
     * Check if membership is blocked
     */
    public function isBlocked(): bool
    {
        return $this->status === self::STATUS_BLOCKED;
    }

    // ==================== ACTIONS ====================

    /**
     * Activate membership
     */
    public function activate(): bool
    {
        return $this->update([
            'is_active' => true,
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    /**
     * Suspend membership
     */
    public function suspend(): bool
    {
        return $this->update([
            'status' => self::STATUS_SUSPENDED,
        ]);
    }

    /**
     * Block membership
     */
    public function block(): bool
    {
        return $this->update([
            'is_active' => false,
            'status' => self::STATUS_BLOCKED,
        ]);
    }

    /**
     * Update last accessed timestamp
     */
    public function touchLastAccessed(): bool
    {
        return $this->update(['last_accessed_at' => now()]);
    }

    /**
     * Set as primary tenant for user
     */
    public function setAsPrimary(): bool
    {
        // Remove primary flag from other memberships
        static::where('user_id', $this->user_id)
            ->where('id', '!=', $this->id)
            ->update(['is_primary' => false]);

        return $this->update(['is_primary' => true]);
    }

    // ==================== SCOPES ====================

    /**
     * Scope active memberships
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                     ->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope by role
     */
    public function scopeWithRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Scope by minimum role level
     */
    public function scopeWithMinimumRole($query, string $minimumRole)
    {
        $requiredLevel = self::ROLE_HIERARCHY[$minimumRole] ?? 0;
        $qualifyingRoles = array_filter(self::ROLE_HIERARCHY, fn($level) => $level >= $requiredLevel);

        return $query->whereIn('role', array_keys($qualifyingRoles));
    }

    /**
     * Scope owners
     */
    public function scopeOwners($query)
    {
        return $query->where(function ($q) {
            $q->where('is_owner', true)
              ->orWhere('role', self::ROLE_OWNER);
        });
    }

    /**
     * Scope admins and above
     */
    public function scopeAdmins($query)
    {
        return $query->whereIn('role', [self::ROLE_OWNER, self::ROLE_ADMIN]);
    }
}
