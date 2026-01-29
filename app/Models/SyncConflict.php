<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SyncConflict
 * 
 * @property string $id
 * @property string|null $entity_type
 * @property string|null $entity_id
 * @property array|null $local_version
 * @property array|null $server_version
 * @property string|null $resolution_strategy
 * @property array|null $resolved_version
 * @property int|null $resolved_by
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon|null $resolved_at
 * 
 * @property User|null $user
 *
 * @package App\Models
 */
class SyncConflict extends Model
{
	use HasUuids;

	protected $table = 'sync_conflicts';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'local_version' => 'json',
		'server_version' => 'json',
		'resolved_version' => 'json',
		'resolved_by' => 'int',
		'resolved_at' => 'datetime'
	];

	protected $fillable = [
		'entity_type',
		'entity_id',
		'local_version',
		'server_version',
		'resolution_strategy',
		'resolved_version',
		'resolved_by',
		'status',
		'resolved_at'
	];

	public function user()
	{
		return $this->belongsTo(User::class, 'resolved_by');
	}
}
