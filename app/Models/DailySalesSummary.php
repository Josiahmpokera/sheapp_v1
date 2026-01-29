<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class DailySalesSummary
 * 
 * @property string $id
 * @property string $store_id
 * @property Carbon $summary_date
 * @property float|null $total_sales
 * @property int|null $total_transactions
 * @property int|null $total_customers
 * @property float|null $avg_transaction_value
 * @property string|null $top_selling_product_id
 * @property float|null $cash_sales
 * @property float|null $mobile_money_sales
 * @property float|null $credit_sales
 * @property float|null $refunds
 * @property Carbon $created_at
 * 
 * @property Store $store
 * @property Product|null $product
 *
 * @package App\Models
 */
class DailySalesSummary extends Model
{
	use HasUuids;

	protected $table = 'daily_sales_summary';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'summary_date' => 'datetime',
		'total_sales' => 'float',
		'total_transactions' => 'int',
		'total_customers' => 'int',
		'avg_transaction_value' => 'float',
		'cash_sales' => 'float',
		'mobile_money_sales' => 'float',
		'credit_sales' => 'float',
		'refunds' => 'float'
	];

	protected $fillable = [
		'store_id',
		'summary_date',
		'total_sales',
		'total_transactions',
		'total_customers',
		'avg_transaction_value',
		'top_selling_product_id',
		'cash_sales',
		'mobile_money_sales',
		'credit_sales',
		'refunds'
	];

	public function store()
	{
		return $this->belongsTo(Store::class);
	}

	public function product()
	{
		return $this->belongsTo(Product::class, 'top_selling_product_id');
	}
}
