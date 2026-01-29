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
 * Class CreditSale
 * 
 * @property string $id
 * @property string $sale_id
 * @property string $customer_id
 * @property string|null $credit_term_id
 * @property float $principal_amount
 * @property float $interest_amount
 * @property float $total_amount_due
 * @property float $amount_paid
 * @property float $balance_due
 * @property string $status
 * @property Carbon $due_date
 * @property Carbon $created_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $defaulted_at
 * @property int $days_overdue
 * 
 * @property CreditTerm|null $credit_term
 * @property Customer $customer
 * @property Sale $sale
 * @property Collection|CreditPaymentSchedule[] $credit_payment_schedules
 * @property Collection|CreditPayment[] $credit_payments
 *
 * @package App\Models
 */
class CreditSale extends Model
{
	use HasUuids;

	protected $table = 'credit_sales';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'principal_amount' => 'float',
		'interest_amount' => 'float',
		'total_amount_due' => 'float',
		'amount_paid' => 'float',
		'balance_due' => 'float',
		'due_date' => 'datetime',
		'completed_at' => 'datetime',
		'defaulted_at' => 'datetime',
		'days_overdue' => 'int'
	];

	protected $fillable = [
		'sale_id',
		'customer_id',
		'credit_term_id',
		'principal_amount',
		'interest_amount',
		'total_amount_due',
		'amount_paid',
		'balance_due',
		'status',
		'due_date',
		'completed_at',
		'defaulted_at',
		'days_overdue'
	];

	public function credit_term()
	{
		return $this->belongsTo(CreditTerm::class);
	}

	public function customer()
	{
		return $this->belongsTo(Customer::class);
	}

	public function sale()
	{
		return $this->belongsTo(Sale::class);
	}

	public function credit_payment_schedules()
	{
		return $this->hasMany(CreditPaymentSchedule::class);
	}

	public function credit_payments()
	{
		return $this->hasMany(CreditPayment::class);
	}
}
