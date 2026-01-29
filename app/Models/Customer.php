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
 * Class Customer
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $phone_number
 * @property string|null $full_name
 * @property string|null $email
 * @property string|null $address
 * @property string $customer_type
 * @property float $credit_limit
 * @property float $current_credit_balance
 * @property int $loyalty_points
 * @property string $loyalty_tier
 * @property float $total_purchases
 * @property int $total_visits
 * @property Carbon|null $first_purchase_date
 * @property Carbon|null $last_purchase_date
 * @property bool $is_active
 * @property int $credit_score
 * @property int $default_count
 * @property int $on_time_payment_count
 * @property string $reminder_preference
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Tenant $tenant
 * @property Collection|CreditSale[] $credit_sales
 * @property Collection|LoyaltyTransaction[] $loyalty_transactions
 * @property Collection|Sale[] $sales
 * @property Collection|WhatsappConversation[] $whatsapp_conversations
 *
 * @package App\Models
 */
class Customer extends Model
{
	use HasUuids;

	protected $table = 'customers';
	public $incrementing = false;
	protected $keyType = 'string';

	protected $casts = [
		'credit_limit' => 'float',
		'current_credit_balance' => 'float',
		'loyalty_points' => 'int',
		'total_purchases' => 'float',
		'total_visits' => 'int',
		'first_purchase_date' => 'datetime',
		'last_purchase_date' => 'datetime',
		'is_active' => 'bool',
		'credit_score' => 'int',
		'default_count' => 'int',
		'on_time_payment_count' => 'int'
	];

	protected $fillable = [
		'tenant_id',
		'phone_number',
		'full_name',
		'email',
		'address',
		'customer_type',
		'credit_limit',
		'current_credit_balance',
		'loyalty_points',
		'loyalty_tier',
		'total_purchases',
		'total_visits',
		'first_purchase_date',
		'last_purchase_date',
		'is_active',
		'credit_score',
		'default_count',
		'on_time_payment_count',
		'reminder_preference'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function credit_sales()
	{
		return $this->hasMany(CreditSale::class);
	}

	public function loyalty_transactions()
	{
		return $this->hasMany(LoyaltyTransaction::class);
	}

	public function sales()
	{
		return $this->hasMany(Sale::class);
	}

	public function whatsapp_conversations()
	{
		return $this->hasMany(WhatsappConversation::class);
	}
}
