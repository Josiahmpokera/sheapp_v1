<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class CommunityAlert
 * 
 * @property string $id
 * @property string|null $posted_by_tenant_id
 * @property string|null $alert_type
 * @property string $alert_message
 * @property string|null $severity
 * @property string|null $region
 * @property bool $is_active
 * @property Carbon $created_at
 * @property Carbon|null $expires_at
 * 
 * @property Tenant|null $tenant
 *
 * @package App\Models
 */
class CommunityAlert extends Model
{
	use HasUuids;

	protected $table = 'community_alerts';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'is_active' => 'bool',
		'expires_at' => 'datetime'
	];

	protected $fillable = [
		'posted_by_tenant_id',
		'alert_type',
		'alert_message',
		'severity',
		'region',
		'is_active',
		'expires_at'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class, 'posted_by_tenant_id');
	}
}
