<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class StaffPerformance
 * 
 * @property string $id
 * @property int $user_id
 * @property string|null $store_id
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property float|null $total_sales
 * @property int|null $transaction_count
 * @property float|null $avg_transaction_value
 * @property int|null $customer_count
 * @property int|null $refund_count
 * @property int|null $void_count
 * @property float|null $commission_earned
 * @property float|null $performance_score
 * @property Carbon $created_at
 * 
 * @property Store|null $store
 * @property User $user
 *
 * @package App\Models
 */
class StaffPerformance extends Model
{
	use HasUuids;

	protected $table = 'staff_performance';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'user_id' => 'int',
		'period_start' => 'datetime',
		'period_end' => 'datetime',
		'total_sales' => 'float',
		'transaction_count' => 'int',
		'avg_transaction_value' => 'float',
		'customer_count' => 'int',
		'refund_count' => 'int',
		'void_count' => 'int',
		'commission_earned' => 'float',
		'performance_score' => 'float'
	];

	protected $fillable = [
		'user_id',
		'store_id',
		'period_start',
		'period_end',
		'total_sales',
		'transaction_count',
		'avg_transaction_value',
		'customer_count',
		'refund_count',
		'void_count',
		'commission_earned',
		'performance_score'
	];

	public function store()
	{
		return $this->belongsTo(Store::class);
	}

	public function user()
	{
		return $this->belongsTo(User::class);
	}
}
