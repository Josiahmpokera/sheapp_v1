<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class InventoryPrediction
 * 
 * @property string $id
 * @property string $store_id
 * @property string $product_id
 * @property Carbon $predicted_date
 * @property float|null $predicted_quantity_needed
 * @property float|null $current_stock
 * @property float|null $suggested_order_quantity
 * @property float|null $confidence_level
 * @property array|null $factors_considered
 * @property Carbon $created_at
 * @property bool $is_actioned
 * 
 * @property Product $product
 * @property Store $store
 *
 * @package App\Models
 */
class InventoryPrediction extends Model
{
	use HasUuids;

	protected $table = 'inventory_predictions';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'predicted_date' => 'datetime',
		'predicted_quantity_needed' => 'float',
		'current_stock' => 'float',
		'suggested_order_quantity' => 'float',
		'confidence_level' => 'float',
		'factors_considered' => 'json',
		'is_actioned' => 'bool'
	];

	protected $fillable = [
		'store_id',
		'product_id',
		'predicted_date',
		'predicted_quantity_needed',
		'current_stock',
		'suggested_order_quantity',
		'confidence_level',
		'factors_considered',
		'is_actioned'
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
