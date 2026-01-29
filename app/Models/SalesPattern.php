<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SalesPattern
 * 
 * @property string $id
 * @property string $store_id
 * @property string $product_id
 * @property string|null $pattern_type
 * @property int|null $day_of_week
 * @property int|null $month
 * @property int|null $hour_of_day
 * @property float|null $avg_quantity
 * @property float|null $std_deviation
 * @property float|null $confidence_score
 * @property Carbon $last_calculated_at
 * 
 * @property Product $product
 * @property Store $store
 *
 * @package App\Models
 */
class SalesPattern extends Model
{
	use HasUuids;

	protected $table = 'sales_patterns';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'day_of_week' => 'int',
		'month' => 'int',
		'hour_of_day' => 'int',
		'avg_quantity' => 'float',
		'std_deviation' => 'float',
		'confidence_score' => 'float',
		'last_calculated_at' => 'datetime'
	];

	protected $fillable = [
		'store_id',
		'product_id',
		'pattern_type',
		'day_of_week',
		'month',
		'hour_of_day',
		'avg_quantity',
		'std_deviation',
		'confidence_score',
		'last_calculated_at'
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
