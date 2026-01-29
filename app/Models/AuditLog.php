<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class AuditLog
 * 
 * @property string $id
 * @property string $tenant_id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $entity_type
 * @property string|null $entity_id
 * @property array|null $old_values
 * @property array|null $new_values
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $created_at
 * 
 * @property Tenant $tenant
 * @property User|null $user
 *
 * @package App\Models
 */
class AuditLog extends Model
{
	use HasUuids;

	protected $table = 'audit_logs';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'user_id' => 'int',
		'old_values' => 'json',
		'new_values' => 'json'
	];

	protected $fillable = [
		'tenant_id',
		'user_id',
		'action',
		'entity_type',
		'entity_id',
		'old_values',
		'new_values',
		'ip_address',
		'user_agent'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function user()
	{
		return $this->belongsTo(User::class);
	}
}
