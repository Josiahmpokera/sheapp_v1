<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ProductPerformance
 * 
 * @property string $id
 * @property string $product_id
 * @property string|null $store_id
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property float|null $units_sold
 * @property float|null $revenue
 * @property float|null $profit
 * @property float|null $profit_margin
 * @property float|null $stock_turnover_days
 * @property int $return_count
 * @property Carbon $created_at
 * 
 * @property Product $product
 * @property Store|null $store
 *
 * @package App\Models
 */
class ProductPerformance extends Model
{
	use HasUuids;

	protected $table = 'product_performance';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'period_start' => 'datetime',
		'period_end' => 'datetime',
		'units_sold' => 'float',
		'revenue' => 'float',
		'profit' => 'float',
		'profit_margin' => 'float',
		'stock_turnover_days' => 'float',
		'return_count' => 'int'
	];

	protected $fillable = [
		'product_id',
		'store_id',
		'period_start',
		'period_end',
		'units_sold',
		'revenue',
		'profit',
		'profit_margin',
		'stock_turnover_days',
		'return_count'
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
