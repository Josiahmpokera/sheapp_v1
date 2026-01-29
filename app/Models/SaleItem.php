<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SaleItem
 * 
 * @property string $id
 * @property string $sale_id
 * @property string|null $product_id
 * @property string|null $scanned_barcode_or_qr
 * @property string $product_name
 * @property float $quantity
 * @property float $unit_price
 * @property float $discount_percent
 * @property float $discount_amount
 * @property float|null $tax_rate
 * @property float|null $tax_amount
 * @property float $line_total
 * @property float|null $cost_price
 * @property string|null $notes
 * 
 * @property Product|null $product
 * @property Sale $sale
 *
 * @package App\Models
 */
class SaleItem extends Model
{
	use HasUuids;

	protected $table = 'sale_items';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'quantity' => 'float',
		'unit_price' => 'float',
		'discount_percent' => 'float',
		'discount_amount' => 'float',
		'tax_rate' => 'float',
		'tax_amount' => 'float',
		'line_total' => 'float',
		'cost_price' => 'float'
	];

	protected $fillable = [
		'sale_id',
		'product_id',
		'scanned_barcode_or_qr',
		'product_name',
		'quantity',
		'unit_price',
		'discount_percent',
		'discount_amount',
		'tax_rate',
		'tax_amount',
		'line_total',
		'cost_price',
		'notes'
	];

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function sale()
	{
		return $this->belongsTo(Sale::class);
	}
}
