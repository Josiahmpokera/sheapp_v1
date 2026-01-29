<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OfflineSyncQueue
 * 
 * @property string $id
 * @property string $store_id
 * @property string|null $entity_type
 * @property string $entity_id
 * @property string|null $operation
 * @property array $data_snapshot
 * @property int $priority
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon|null $synced_at
 * @property int $retry_count
 * @property string|null $error_message
 * 
 * @property Store $store
 *
 * @package App\Models
 */
class OfflineSyncQueue extends Model
{
	use HasUuids;

	protected $table = 'offline_sync_queue';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'data_snapshot' => 'json',
		'priority' => 'int',
		'synced_at' => 'datetime',
		'retry_count' => 'int'
	];

	protected $fillable = [
		'store_id',
		'entity_type',
		'entity_id',
		'operation',
		'data_snapshot',
		'priority',
		'status',
		'synced_at',
		'retry_count',
		'error_message'
	];

	public function store()
	{
		return $this->belongsTo(Store::class);
	}
}
