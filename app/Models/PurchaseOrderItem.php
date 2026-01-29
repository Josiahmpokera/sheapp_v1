<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class PurchaseOrderItem
 * 
 * @property string $id
 * @property string $po_id
 * @property string|null $product_id
 * @property float $quantity_ordered
 * @property float $unit_price
 * @property float $quantity_received
 * @property float|null $line_total
 * @property string|null $notes
 * 
 * @property PurchaseOrder $purchase_order
 * @property Product|null $product
 * @property Collection|StockBatch[] $stock_batches
 *
 * @package App\Models
 */
class PurchaseOrderItem extends Model
{
	use HasUuids;

	protected $table = 'purchase_order_items';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'quantity_ordered' => 'float',
		'unit_price' => 'float',
		'quantity_received' => 'float',
		'line_total' => 'float'
	];

	protected $fillable = [
		'po_id',
		'product_id',
		'quantity_ordered',
		'unit_price',
		'quantity_received',
		'line_total',
		'notes'
	];

	public function purchase_order()
	{
		return $this->belongsTo(PurchaseOrder::class, 'po_id');
	}

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function stock_batches()
	{
		return $this->hasMany(StockBatch::class);
	}
}
