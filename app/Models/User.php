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
}
