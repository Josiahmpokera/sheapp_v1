<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Inventory
 * 
 * @property string $id
 * @property string $store_id
 * @property string $product_id
 * @property float $quantity_on_hand
 * @property float $reorder_level
 * @property float $reorder_quantity
 * @property float|null $maximum_stock_level
 * @property Carbon|null $last_counted_at
 * @property Carbon|null $last_restocked_at
 * @property string|null $location_in_store
 * @property Carbon $updated_at
 * 
 * @property Product $product
 * @property Store $store
 *
 * @package App\Models
 */
class Inventory extends Model
{
	use HasUuids;

	protected $table = 'inventory';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'quantity_on_hand' => 'float',
		'reorder_level' => 'float',
		'reorder_quantity' => 'float',
		'maximum_stock_level' => 'float',
		'last_counted_at' => 'datetime',
		'last_restocked_at' => 'datetime'
	];

	protected $fillable = [
		'store_id',
		'product_id',
		'quantity_on_hand',
		'reorder_level',
		'reorder_quantity',
		'maximum_stock_level',
		'last_counted_at',
		'last_restocked_at',
		'location_in_store'
	];

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function store()
	{
		return $this->belongsTo(Store::class);
	}
}
