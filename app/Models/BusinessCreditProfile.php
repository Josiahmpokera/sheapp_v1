<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class BusinessCreditProfile
 * 
 * @property string $id
 * @property string $tenant_id
 * @property int $credit_score
 * @property float|null $total_revenue_12m
 * @property float|null $avg_monthly_revenue
 * @property int|null $revenue_consistency_score
 * @property float|null $inventory_turnover_ratio
 * @property float|null $debt_to_income_ratio
 * @property int|null $payment_history_score
 * @property int|null $business_age_months
 * @property Carbon $last_calculated_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class BusinessCreditProfile extends Model
{
	use HasUuids;

	protected $table = 'business_credit_profile';
	public $incrementing = false;
	protected $keyType = 'string';

	protected $casts = [
		'credit_score' => 'int',
		'total_revenue_12m' => 'float',
		'avg_monthly_revenue' => 'float',
		'revenue_consistency_score' => 'int',
		'inventory_turnover_ratio' => 'float',
		'debt_to_income_ratio' => 'float',
		'payment_history_score' => 'int',
		'business_age_months' => 'int',
		'last_calculated_at' => 'datetime'
	];

	protected $fillable = [
		'tenant_id',
		'credit_score',
		'total_revenue_12m',
		'avg_monthly_revenue',
		'revenue_consistency_score',
		'inventory_turnover_ratio',
		'debt_to_income_ratio',
		'payment_history_score',
		'business_age_months',
		'last_calculated_at'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
