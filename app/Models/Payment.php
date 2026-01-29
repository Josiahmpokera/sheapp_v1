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
 * Class Payment
 * 
 * @property string $id
 * @property string $sale_id
 * @property string|null $payment_method_id
 * @property string $payment_type
 * @property float $amount
 * @property string|null $reference_number
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon|null $confirmed_at
 * @property string|null $customer_phone
 * @property string|null $provider
 * @property string|null $provider_reference
 * @property bool $processed_offline
 * @property bool $synced
 * @property int $retry_count
 * @property string|null $error_message
 * 
 * @property PaymentMethod|null $payment_method
 * @property Sale $sale
 * @property Collection|CreditPayment[] $credit_payments
 *
 * @package App\Models
 */
class Payment extends Model
{
	use HasUuids;

	protected $table = 'payments';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'amount' => 'float',
		'confirmed_at' => 'datetime',
		'processed_offline' => 'bool',
		'synced' => 'bool',
		'retry_count' => 'int'
	];

	protected $fillable = [
		'sale_id',
		'payment_method_id',
		'payment_type',
		'amount',
		'reference_number',
		'status',
		'confirmed_at',
		'customer_phone',
		'provider',
		'provider_reference',
		'processed_offline',
		'synced',
		'retry_count',
		'error_message'
	];

	public function payment_method()
	{
		return $this->belongsTo(PaymentMethod::class);
	}

	public function sale()
	{
		return $this->belongsTo(Sale::class);
	}

	public function credit_payments()
	{
		return $this->hasMany(CreditPayment::class);
	}
}
