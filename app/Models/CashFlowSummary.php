<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class CashFlowSummary
 * 
 * @property string $id
 * @property string $tenant_id
 * @property Carbon $summary_date
 * @property float|null $opening_balance
 * @property float|null $total_income
 * @property float|null $total_expenses
 * @property float|null $closing_balance
 * @property float|null $cash_on_hand
 * @property float|null $mobile_money_balance
 * @property float|null $bank_balance
 * @property Carbon $created_at
 * 
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class CashFlowSummary extends Model
{
	use HasUuids;

	protected $table = 'cash_flow_summary';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'summary_date' => 'datetime',
		'opening_balance' => 'float',
		'total_income' => 'float',
		'total_expenses' => 'float',
		'closing_balance' => 'float',
		'cash_on_hand' => 'float',
		'mobile_money_balance' => 'float',
		'bank_balance' => 'float'
	];

	protected $fillable = [
		'tenant_id',
		'summary_date',
		'opening_balance',
		'total_income',
		'total_expenses',
		'closing_balance',
		'cash_on_hand',
		'mobile_money_balance',
		'bank_balance'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
