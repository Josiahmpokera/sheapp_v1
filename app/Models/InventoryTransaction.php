<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class InventoryTransaction
 * 
 * @property string $id
 * @property string $store_id
 * @property string $product_id
 * @property string|null $batch_id
 * @property string $transaction_type
 * @property float $quantity_change
 * @property float $quantity_before
 * @property float $quantity_after
 * @property float|null $cost_per_unit
 * @property string|null $reference_id
 * @property string|null $reference_type
 * @property string|null $reason
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property bool $synced
 * 
 * @property StockBatch|null $stock_batch
 * @property User|null $user
 * @property Product $product
 * @property Store $store
 *
 * @package App\Models
 */
class InventoryTransaction extends Model
{
	use HasUuids;

	protected $table = 'inventory_transactions';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'quantity_change' => 'float',
		'quantity_before' => 'float',
		'quantity_after' => 'float',
		'cost_per_unit' => 'float',
		'created_by' => 'int',
		'synced' => 'bool'
	];

	protected $fillable = [
		'store_id',
		'product_id',
		'batch_id',
		'transaction_type',
		'quantity_change',
		'quantity_before',
		'quantity_after',
		'cost_per_unit',
		'reference_id',
		'reference_type',
		'reason',
		'created_by',
		'synced'
	];

	public function stock_batch()
	{
		return $this->belongsTo(StockBatch::class, 'batch_id');
	}

	public function user()
	{
		return $this->belongsTo(User::class, 'created_by');
	}

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function store()
	{
		return $this->belongsTo(Store::class);
	}
}
