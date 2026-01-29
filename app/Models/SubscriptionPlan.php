<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SubscriptionPlan
 * 
 * @property string $id
 * @property string $plan_name
 * @property string $plan_code
 * @property float|null $monthly_price
 * @property float|null $transaction_fee_percent
 * @property int|null $max_stores
 * @property int|null $max_products
 * @property int|null $max_users
 * @property array|null $features
 * @property bool $is_active
 * @property Carbon $created_at
 * 
 * @property Collection|SubscriptionHistory[] $subscription_histories
 *
 * @package App\Models
 */
class SubscriptionPlan extends Model
{
	use HasUuids;

	protected $table = 'subscription_plans';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'monthly_price' => 'float',
		'transaction_fee_percent' => 'float',
		'max_stores' => 'int',
		'max_products' => 'int',
		'max_users' => 'int',
		'features' => 'json',
		'is_active' => 'bool'
	];

	protected $fillable = [
		'plan_name',
		'plan_code',
		'monthly_price',
		'transaction_fee_percent',
		'max_stores',
		'max_products',
		'max_users',
		'features',
		'is_active'
	];

	public function subscription_histories()
	{
		return $this->hasMany(SubscriptionHistory::class, 'plan_id');
	}
}
