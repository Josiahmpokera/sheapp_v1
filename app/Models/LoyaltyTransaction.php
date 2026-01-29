<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class LoyaltyTransaction
 * 
 * @property string $id
 * @property string $customer_id
 * @property string $transaction_type
 * @property int $points_change
 * @property int $points_before
 * @property int $points_after
 * @property string|null $reference_id
 * @property string|null $description
 * @property Carbon $created_at
 * @property Carbon|null $expires_at
 * @property bool $sms_sent
 * 
 * @property Customer $customer
 *
 * @package App\Models
 */
class LoyaltyTransaction extends Model
{
	use HasUuids;

	protected $table = 'loyalty_transactions';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'points_change' => 'int',
		'points_before' => 'int',
		'points_after' => 'int',
		'expires_at' => 'datetime',
		'sms_sent' => 'bool'
	];

	protected $fillable = [
		'customer_id',
		'transaction_type',
		'points_change',
		'points_before',
		'points_after',
		'reference_id',
		'description',
		'expires_at',
		'sms_sent'
	];

	public function customer()
	{
		return $this->belongsTo(Customer::class);
	}
}
