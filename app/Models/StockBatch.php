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
 * Class StockBatch
 * 
 * @property string $id
 * @property string $store_id
 * @property string $product_id
 * @property string|null $batch_number
 * @property float $quantity_received
 * @property float $quantity_remaining
 * @property Carbon $received_date
 * @property string|null $purchase_order_id
 * @property string|null $purchase_order_item_id
 * @property Carbon|null $expiry_date
 * @property float|null $unit_cost
 * @property Carbon $created_at
 * 
 * @property Product $product
 * @property PurchaseOrder|null $purchase_order
 * @property PurchaseOrderItem|null $purchase_order_item
 * @property Store $store
 * @property Collection|InventoryTransaction[] $inventory_transactions
 *
 * @package App\Models
 */
class StockBatch extends Model
{
	use HasUuids;

	protected $table = 'stock_batches';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'quantity_received' => 'float',
		'quantity_remaining' => 'float',
		'received_date' => 'datetime',
		'expiry_date' => 'datetime',
		'unit_cost' => 'float'
	];

	protected $fillable = [
		'store_id',
		'product_id',
		'batch_number',
		'quantity_received',
		'quantity_remaining',
		'received_date',
		'purchase_order_id',
		'purchase_order_item_id',
		'expiry_date',
		'unit_cost'
	];

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function purchase_order()
	{
		return $this->belongsTo(PurchaseOrder::class);
	}

	public function purchase_order_item()
	{
		return $this->belongsTo(PurchaseOrderItem::class);
	}

	public function store()
	{
		return $this->belongsTo(Store::class);
	}

	public function inventory_transactions()
	{
		return $this->hasMany(InventoryTransaction::class, 'batch_id');
	}
}
