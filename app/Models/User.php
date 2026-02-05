<?php

/**
 * Created by Reliese Model.
 * Updated for Laravel Auth + JWT (extends Authenticatable, implements JWTSubject).
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * Class User
 *
 * @property int $id
 * @property string|null $tenant_id
 * @property string|null $store_id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $username
 * @property string|null $phone_number
 * @property string|null $full_name
 * @property string|null $role
 * @property bool $is_active
 * @property string $status
 * @property Carbon|null $status_changed_at
 * @property int|null $status_changed_by
 * @property Carbon|null $last_login_at
 * @property string|null $pin_code
 * @property bool $biometric_enabled
 * @property string|null $login_method_preference
 *
 * @property User|null $user
 * @property Store|null $store
 * @property Tenant|null $tenant
 * @property Collection|AuditLog[] $audit_logs
 * @property Collection|Expense[] $expenses
 * @property Collection|InventoryTransaction[] $inventory_transactions
 * @property Collection|InventoryTransfer[] $inventory_transfers
 * @property Collection|MobileMoneyReconciliation[] $mobile_money_reconciliations
 * @property Collection|PettyCashTransaction[] $petty_cash_transactions
 * @property Collection|PurchaseOrder[] $purchase_orders
 * @property Collection|Sale[] $sales
 * @property Collection|StaffPerformance[] $staff_performances
 * @property Collection|SyncConflict[] $sync_conflicts
 * @property Collection|TaxReport[] $tax_reports
 * @property Collection|UserPasskey[] $user_passkeys
 * @property Collection|UserPermission[] $user_permissions
 * @property Collection|User[] $users
 * @property Collection|VoiceCommand[] $voice_commands
 * @property Collection|VoiceShortcut[] $voice_shortcuts
 */
class User extends Authenticatable implements JWTSubject
{
	use Notifiable;

	protected $table = 'users';

	protected $casts = [
		'email_verified_at' => 'datetime',
		'is_active' => 'bool',
		'status_changed_at' => 'datetime',
		'status_changed_by' => 'int',
		'last_login_at' => 'datetime',
		'biometric_enabled' => 'bool',
		'password' => 'hashed',
	];

	protected $hidden = [
		'password',
		'remember_token',
		'pin_code',
	];

	protected $fillable = [
		'tenant_id',
		'store_id',
		'name',
		'email',
		'email_verified_at',
		'password',
		'username',
		'phone_number',
		'full_name',
		'role',
		'is_active',
		'status',
		'status_changed_at',
		'status_changed_by',
		'last_login_at',
		'pin_code',
		'biometric_enabled',
		'login_method_preference',
	];

	/** JWT: identifier for the token subject. */
	public function getJWTIdentifier(): mixed
	{
		return $this->getKey();
	}

	/** JWT: custom claims (tenant_id, role) for authorization. */
	public function getJWTCustomClaims(): array
	{
		return [
			'tenant_id' => $this->tenant_id,
			'role' => $this->role,
		];
	}

	public function user()
	{
		return $this->belongsTo(User::class, 'status_changed_by');
	}

	public function store()
	{
		return $this->belongsTo(Store::class);
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function audit_logs()
	{
		return $this->hasMany(AuditLog::class);
	}

	public function expenses()
	{
		return $this->hasMany(Expense::class, 'created_by');
	}

	public function inventory_transactions()
	{
		return $this->hasMany(InventoryTransaction::class, 'created_by');
	}

	public function inventory_transfers()
	{
		return $this->hasMany(InventoryTransfer::class, 'requested_by');
	}

	public function mobile_money_reconciliations()
	{
		return $this->hasMany(MobileMoneyReconciliation::class, 'reconciled_by');
	}

	public function petty_cash_transactions()
	{
		return $this->hasMany(PettyCashTransaction::class, 'created_by');
	}

	public function purchase_orders()
	{
		return $this->hasMany(PurchaseOrder::class, 'created_by');
	}

	public function sales()
	{
		return $this->hasMany(Sale::class, 'cashier_id');
	}

	public function staff_performances()
	{
		return $this->hasMany(StaffPerformance::class);
	}

	public function sync_conflicts()
	{
		return $this->hasMany(SyncConflict::class, 'resolved_by');
	}

	public function tax_reports()
	{
		return $this->hasMany(TaxReport::class, 'generated_by');
	}

	public function user_passkeys()
	{
		return $this->hasMany(UserPasskey::class);
	}

	public function user_permissions()
	{
		return $this->hasMany(UserPermission::class);
	}

	public function users()
	{
		return $this->hasMany(User::class, 'status_changed_by');
	}

	public function voice_commands()
	{
		return $this->hasMany(VoiceCommand::class);
	}

	public function voice_shortcuts()
	{
		return $this->hasMany(VoiceShortcut::class);
	}

	public function store_access()
	{
		return $this->hasMany(UserStoreAccess::class);
	}

	/**
	 * Get stores the user has explicit access to.
	 */
	public function accessible_stores()
	{
		return $this->belongsToMany(Store::class, 'user_store_access', 'user_id', 'store_id')
			->withPivot(['access_level', 'is_primary', 'is_active'])
			->wherePivot('is_active', true);
	}

	// ==================== MULTI-TENANT RELATIONSHIPS ====================

	/**
	 * Get all tenant memberships for this user.
	 */
	public function tenant_memberships()
	{
		return $this->hasMany(UserTenant::class);
	}

	/**
	 * Get all tenants/businesses this user belongs to.
	 */
	public function tenants()
	{
		return $this->belongsToMany(Tenant::class, 'user_tenants', 'user_id', 'tenant_id')
			->withPivot(['role', 'is_owner', 'is_primary', 'is_active', 'status', 'job_title', 'joined_at'])
			->wherePivot('is_active', true)
			->wherePivot('status', 'active');
	}

	/**
	 * Get active tenant memberships.
	 */
	public function active_tenant_memberships()
	{
		return $this->hasMany(UserTenant::class)->active();
	}

	/**
	 * Get the primary tenant membership.
	 */
	public function primary_tenant_membership()
	{
		return $this->hasOne(UserTenant::class)->where('is_primary', true);
	}

	/**
	 * Get membership for a specific tenant.
	 */
	public function getMembershipForTenant(string $tenantId): ?UserTenant
	{
		return $this->tenant_memberships()->where('tenant_id', $tenantId)->first();
	}

	/**
	 * Check if user belongs to a specific tenant.
	 */
	public function belongsToTenant(string $tenantId): bool
	{
		return $this->tenant_memberships()
			->where('tenant_id', $tenantId)
			->where('is_active', true)
			->where('status', 'active')
			->exists();
	}

	/**
	 * Check if user is owner of a specific tenant.
	 */
	public function isOwnerOfTenant(string $tenantId): bool
	{
		$membership = $this->getMembershipForTenant($tenantId);
		return $membership ? $membership->isOwner() : false;
	}

	/**
	 * Check if user is admin in a specific tenant.
	 */
	public function isAdminInTenant(string $tenantId): bool
	{
		$membership = $this->getMembershipForTenant($tenantId);
		return $membership ? $membership->isAdmin() : false;
	}

	/**
	 * Get user's role in a specific tenant.
	 */
	public function getRoleInTenant(string $tenantId): ?string
	{
		$membership = $this->getMembershipForTenant($tenantId);
		return $membership?->role;
	}

	/**
	 * Get primary tenant.
	 */
	public function getPrimaryTenant(): ?Tenant
	{
		$membership = $this->primary_tenant_membership;
		return $membership?->tenant;
	}

	/**
	 * Set the current active tenant context.
	 * This updates the tenant_id on the user for the current session.
	 */
	public function setActiveTenant(string $tenantId): bool
	{
		if (!$this->belongsToTenant($tenantId)) {
			return false;
		}

		// Update current tenant context
		$this->tenant_id = $tenantId;
		$this->save();

		// Update last accessed timestamp on membership
		$membership = $this->getMembershipForTenant($tenantId);
		$membership?->touchLastAccessed();

		return true;
	}

	/**
	 * Get the number of businesses/tenants this user belongs to.
	 */
	public function getBusinessCountAttribute(): int
	{
		return $this->active_tenant_memberships()->count();
	}

	/**
	 * Check if user has access to multiple businesses.
	 */
	public function hasMultipleBusinesses(): bool
	{
		return $this->business_count > 1;
	}

	// ==================== LEGACY ROLE CHECKS (for backward compatibility) ====================

	/**
	 * Check if user is owner (either by role or tenant ownership).
	 */
	public function isOwner(): bool
	{
		if ($this->tenant_id) {
			return $this->isOwnerOfTenant($this->tenant_id);
		}
		return $this->role === 'owner';
	}

	/**
	 * Check if user is admin in current tenant context.
	 */
	public function isAdmin(): bool
	{
		if ($this->tenant_id) {
			$membership = $this->getMembershipForTenant($this->tenant_id);
			if ($membership) {
				return $membership->isAdmin();
			}
		}
		return in_array($this->role, ['owner', 'admin']);
	}

	/**
	 * Check if user is manager or higher in current tenant context.
	 */
	public function isManager(): bool
	{
		if ($this->tenant_id) {
			$membership = $this->getMembershipForTenant($this->tenant_id);
			if ($membership) {
				return $membership->isManager();
			}
		}
		return in_array($this->role, ['owner', 'admin', 'manager']);
	}

	/**
	 * Get the user's effective role in current tenant context.
	 */
	public function getEffectiveRoleAttribute(): string
	{
		if ($this->tenant_id) {
			$membership = $this->getMembershipForTenant($this->tenant_id);
			if ($membership) {
				return $membership->role;
			}
		}
		return $this->role ?? 'staff';
	}
}
