<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class CreditPayment
 * 
 * @property string $id
 * @property string $credit_sale_id
 * @property string|null $payment_id
 * @property float $amount
 * @property Carbon $payment_date
 * @property Carbon $created_at
 * 
 * @property CreditSale $credit_sale
 * @property Payment|null $payment
 *
 * @package App\Models
 */
class CreditPayment extends Model
{
	use HasUuids;

	protected $table = 'credit_payments';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'amount' => 'float',
		'payment_date' => 'datetime'
	];

	protected $fillable = [
		'credit_sale_id',
		'payment_id',
		'amount',
		'payment_date'
	];

	public function credit_sale()
	{
		return $this->belongsTo(CreditSale::class);
	}

	public function payment()
	{
		return $this->belongsTo(Payment::class);
	}
}
