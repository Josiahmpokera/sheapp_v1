<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SupplierProduct
 * 
 * @property string $id
 * @property string $supplier_id
 * @property string $product_id
 * @property string|null $supplier_product_code
 * @property float $unit_price
 * @property float $minimum_order_quantity
 * @property int|null $lead_time_days
 * @property bool $is_preferred
 * @property Carbon $last_price_update
 * 
 * @property Product $product
 * @property Supplier $supplier
 *
 * @package App\Models
 */
class SupplierProduct extends Model
{
	use HasUuids;

	protected $table = 'supplier_products';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'unit_price' => 'float',
		'minimum_order_quantity' => 'float',
		'lead_time_days' => 'int',
		'is_preferred' => 'bool',
		'last_price_update' => 'datetime'
	];

	protected $fillable = [
		'supplier_id',
		'product_id',
		'supplier_product_code',
		'unit_price',
		'minimum_order_quantity',
		'lead_time_days',
		'is_preferred',
		'last_price_update'
	];

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function supplier()
	{
		return $this->belongsTo(Supplier::class);
	}
}
