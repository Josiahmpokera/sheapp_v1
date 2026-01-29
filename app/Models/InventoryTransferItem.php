<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class InventoryTransferItem
 * 
 * @property string $id
 * @property string $transfer_id
 * @property string|null $product_id
 * @property float $quantity_requested
 * @property float|null $quantity_sent
 * @property float|null $quantity_received
 * @property string|null $notes
 * 
 * @property Product|null $product
 * @property InventoryTransfer $inventory_transfer
 *
 * @package App\Models
 */
class InventoryTransferItem extends Model
{
	use HasUuids;

	protected $table = 'inventory_transfer_items';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'quantity_requested' => 'float',
		'quantity_sent' => 'float',
		'quantity_received' => 'float'
	];

	protected $fillable = [
		'transfer_id',
		'product_id',
		'quantity_requested',
		'quantity_sent',
		'quantity_received',
		'notes'
	];

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function inventory_transfer()
	{
		return $this->belongsTo(InventoryTransfer::class, 'transfer_id');
	}
}
