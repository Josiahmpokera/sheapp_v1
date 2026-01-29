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
 * Class InventoryTransfer
 * 
 * @property string $id
 * @property string $transfer_number
 * @property string|null $from_store_id
 * @property string|null $to_store_id
 * @property string $status
 * @property int|null $requested_by
 * @property int|null $approved_by
 * @property int|null $received_by
 * @property string|null $notes
 * @property Carbon $requested_at
 * @property Carbon|null $approved_at
 * @property Carbon|null $received_at
 * 
 * @property User|null $user
 * @property Store|null $store
 * @property Collection|InventoryTransferItem[] $inventory_transfer_items
 *
 * @package App\Models
 */
class InventoryTransfer extends Model
{
	use HasUuids;

	protected $table = 'inventory_transfers';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'requested_by' => 'int',
		'approved_by' => 'int',
		'received_by' => 'int',
		'requested_at' => 'datetime',
		'approved_at' => 'datetime',
		'received_at' => 'datetime'
	];

	protected $fillable = [
		'transfer_number',
		'from_store_id',
		'to_store_id',
		'status',
		'requested_by',
		'approved_by',
		'received_by',
		'notes',
		'requested_at',
		'approved_at',
		'received_at'
	];

	public function requestedByUser()
	{
		return $this->belongsTo(User::class, 'requested_by');
	}

	public function approvedByUser()
	{
		return $this->belongsTo(User::class, 'approved_by');
	}

	public function receivedByUser()
	{
		return $this->belongsTo(User::class, 'received_by');
	}

	/** Alias for requestedByUser (backward compatibility). */
	public function user()
	{
		return $this->requestedByUser();
	}

	public function from_store()
	{
		return $this->belongsTo(Store::class, 'from_store_id');
	}

	public function to_store()
	{
		return $this->belongsTo(Store::class, 'to_store_id');
	}

	/** Alias for to_store (backward compatibility). */
	public function store()
	{
		return $this->to_store();
	}

	public function inventory_transfer_items()
	{
		return $this->hasMany(InventoryTransferItem::class, 'transfer_id');
	}
}
