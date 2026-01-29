<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class CreditPaymentSchedule
 * 
 * @property string $id
 * @property string $credit_sale_id
 * @property int $installment_number
 * @property Carbon $due_date
 * @property float $amount_due
 * @property float $amount_paid
 * @property string $status
 * @property Carbon|null $paid_at
 * @property Carbon|null $reminder_sent_at
 * @property bool $sms_sent
 * @property bool $email_sent
 * @property Carbon|null $email_sent_at
 * 
 * @property CreditSale $credit_sale
 *
 * @package App\Models
 */
class CreditPaymentSchedule extends Model
{
	use HasUuids;

	protected $table = 'credit_payment_schedule';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'installment_number' => 'int',
		'due_date' => 'datetime',
		'amount_due' => 'float',
		'amount_paid' => 'float',
		'paid_at' => 'datetime',
		'reminder_sent_at' => 'datetime',
		'sms_sent' => 'bool',
		'email_sent' => 'bool',
		'email_sent_at' => 'datetime'
	];

	protected $fillable = [
		'credit_sale_id',
		'installment_number',
		'due_date',
		'amount_due',
		'amount_paid',
		'status',
		'paid_at',
		'reminder_sent_at',
		'sms_sent',
		'email_sent',
		'email_sent_at'
	];

	public function credit_sale()
	{
		return $this->belongsTo(CreditSale::class);
	}
}
