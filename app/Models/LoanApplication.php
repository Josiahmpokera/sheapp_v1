<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class LoanApplication
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $bank_connection_id
 * @property float $loan_amount_requested
 * @property string|null $loan_purpose
 * @property string $application_status
 * @property array|null $credit_report_data
 * @property Carbon|null $submitted_at
 * @property Carbon|null $approved_at
 * @property float|null $approved_amount
 * @property float|null $interest_rate
 * @property int|null $loan_term_months
 * @property Carbon $created_at
 * 
 * @property BankConnection|null $bank_connection
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class LoanApplication extends Model
{
	use HasUuids;

	protected $table = 'loan_applications';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'loan_amount_requested' => 'float',
		'credit_report_data' => 'json',
		'submitted_at' => 'datetime',
		'approved_at' => 'datetime',
		'approved_amount' => 'float',
		'interest_rate' => 'float',
		'loan_term_months' => 'int'
	];

	protected $fillable = [
		'tenant_id',
		'bank_connection_id',
		'loan_amount_requested',
		'loan_purpose',
		'application_status',
		'credit_report_data',
		'submitted_at',
		'approved_at',
		'approved_amount',
		'interest_rate',
		'loan_term_months'
	];

	public function bank_connection()
	{
		return $this->belongsTo(BankConnection::class);
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
