<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class TransactionFee
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $sale_id
 * @property float|null $fee_amount
 * @property string|null $fee_type
 * @property string|null $billing_period
 * @property bool $paid
 * @property Carbon|null $paid_at
 * @property Carbon $created_at
 * 
 * @property Sale|null $sale
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class TransactionFee extends Model
{
	use HasUuids;

	protected $table = 'transaction_fees';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'fee_amount' => 'float',
		'paid' => 'bool',
		'paid_at' => 'datetime'
	];

	protected $fillable = [
		'tenant_id',
		'sale_id',
		'fee_amount',
		'fee_type',
		'billing_period',
		'paid',
		'paid_at'
	];

	public function sale()
	{
		return $this->belongsTo(Sale::class);
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
