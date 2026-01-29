<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class PaymentMethod
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $method_name
 * @property string $method_type
 * @property string|null $provider
 * @property bool $is_active
 * @property bool $requires_online
 * @property string|null $account_number
 * @property array|null $api_credentials
 * @property float $commission_rate
 * @property Carbon $created_at
 * 
 * @property Tenant $tenant
 * @property Collection|Expense[] $expenses
 * @property Collection|Payment[] $payments
 *
 * @package App\Models
 */
class PaymentMethod extends Model
{
	use HasUuids;

	protected $table = 'payment_methods';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'is_active' => 'bool',
		'requires_online' => 'bool',
		'api_credentials' => 'json',
		'commission_rate' => 'float'
	];

	protected $fillable = [
		'tenant_id',
		'method_name',
		'method_type',
		'provider',
		'is_active',
		'requires_online',
		'account_number',
		'api_credentials',
		'commission_rate'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function expenses()
	{
		return $this->hasMany(Expense::class);
	}

	public function payments()
	{
		return $this->hasMany(Payment::class);
	}
}
