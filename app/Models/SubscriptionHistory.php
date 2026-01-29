<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SubscriptionHistory
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $plan_id
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property float|null $amount_paid
 * @property string|null $payment_method
 * @property string|null $payment_reference
 * @property string $status
 * @property Carbon $created_at
 * 
 * @property SubscriptionPlan|null $subscription_plan
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class SubscriptionHistory extends Model
{
	use HasUuids;

	protected $table = 'subscription_history';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'start_date' => 'datetime',
		'end_date' => 'datetime',
		'amount_paid' => 'float'
	];

	protected $fillable = [
		'tenant_id',
		'plan_id',
		'start_date',
		'end_date',
		'amount_paid',
		'payment_method',
		'payment_reference',
		'status'
	];

	public function subscription_plan()
	{
		return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
