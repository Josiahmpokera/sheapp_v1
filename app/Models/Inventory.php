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

	public function variant()
	{
		return $this->belongsTo(ProductVariant::class, 'variant_id');
	}

	/**
	 * Check if inventory is at or below reorder level
	 */
	public function needsReorder(): bool
	{
		return $this->quantity_on_hand <= $this->reorder_level;
	}

	/**
	 * Check if inventory is out of stock
	 */
	public function isOutOfStock(): bool
	{
		return $this->quantity_on_hand <= 0;
	}

	/**
	 * Check if inventory is overstocked
	 */
	public function isOverstocked(): bool
	{
		return $this->maximum_stock_level && $this->quantity_on_hand > $this->maximum_stock_level;
	}

	/**
	 * Get inventory value at cost
	 */
	public function getValueAtCostAttribute(): float
	{
		return $this->quantity_on_hand * ($this->product->cost_price ?? 0);
	}

	/**
	 * Scope low stock items
	 */
	public function scopeLowStock($query)
	{
		return $query->whereColumn('quantity_on_hand', '<=', 'reorder_level');
	}

	/**
	 * Scope out of stock items
	 */
	public function scopeOutOfStock($query)
	{
		return $query->where('quantity_on_hand', '<=', 0);
	}

	/**
	 * Scope by store
	 */
	public function scopeForStore($query, string $storeId)
	{
		return $query->where('store_id', $storeId);
	}
}
