<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class NetworkMember
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $network_name
 * @property string $member_status
 * @property int $trust_score
 * @property Carbon $joined_at
 * @property bool $verified
 * 
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class NetworkMember extends Model
{
	use HasUuids;

	protected $table = 'network_members';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'trust_score' => 'int',
		'joined_at' => 'datetime',
		'verified' => 'bool'
	];

	protected $fillable = [
		'tenant_id',
		'network_name',
		'member_status',
		'trust_score',
		'joined_at',
		'verified'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
