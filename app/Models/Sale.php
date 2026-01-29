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
 * Class Sale
 * 
 * @property string $id
 * @property string $sale_number
 * @property string $tenant_id
 * @property string|null $store_id
 * @property string|null $customer_id
 * @property int|null $cashier_id
 * @property string $sale_type
 * @property string $status
 * @property float $subtotal
 * @property float $tax_amount
 * @property float $discount_amount
 * @property float $total_amount
 * @property float $amount_paid
 * @property float $amount_due
 * @property string $payment_status
 * @property string|null $notes
 * @property Carbon $created_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property bool $synced
 * @property bool $created_offline
 * @property string|null $fiscal_receipt_number
 * @property string|null $fiscal_verification_code
 * @property bool $tra_submitted
 * @property Carbon|null $tra_submitted_at
 * @property bool $created_via_voice
 * @property string|null $voice_command_text
 * 
 * @property User|null $user
 * @property Customer|null $customer
 * @property Store|null $store
 * @property Tenant $tenant
 * @property Collection|CreditSale[] $credit_sales
 * @property Collection|Payment[] $payments
 * @property Collection|SaleItem[] $sale_items
 * @property Collection|TransactionFee[] $transaction_fees
 * @property Collection|WhatsappOrder[] $whatsapp_orders
 *
 * @package App\Models
 */
class Sale extends Model
{
	use HasUuids;

	protected $table = 'sales';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'cashier_id' => 'int',
		'subtotal' => 'float',
		'tax_amount' => 'float',
		'discount_amount' => 'float',
		'total_amount' => 'float',
		'amount_paid' => 'float',
		'amount_due' => 'float',
		'completed_at' => 'datetime',
		'cancelled_at' => 'datetime',
		'synced' => 'bool',
		'created_offline' => 'bool',
		'tra_submitted' => 'bool',
		'tra_submitted_at' => 'datetime',
		'created_via_voice' => 'bool'
	];

	protected $fillable = [
		'sale_number',
		'tenant_id',
		'store_id',
		'customer_id',
		'cashier_id',
		'sale_type',
		'status',
		'subtotal',
		'tax_amount',
		'discount_amount',
		'total_amount',
		'amount_paid',
		'amount_due',
		'payment_status',
		'notes',
		'completed_at',
		'cancelled_at',
		'synced',
		'created_offline',
		'fiscal_receipt_number',
		'fiscal_verification_code',
		'tra_submitted',
		'tra_submitted_at',
		'created_via_voice',
		'voice_command_text'
	];

	/** Cashier who processed the sale. */
	public function cashier()
	{
		return $this->belongsTo(User::class, 'cashier_id');
	}

	/** Alias for cashier (backward compatibility). */
	public function user()
	{
		return $this->cashier();
	}

	public function customer()
	{
		return $this->belongsTo(Customer::class);
	}

	public function store()
	{
		return $this->belongsTo(Store::class);
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function credit_sales()
	{
		return $this->hasMany(CreditSale::class);
	}

	public function payments()
	{
		return $this->hasMany(Payment::class);
	}

	public function sale_items()
	{
		return $this->hasMany(SaleItem::class);
	}

	public function transaction_fees()
	{
		return $this->hasMany(TransactionFee::class);
	}

	public function whatsapp_orders()
	{
		return $this->hasMany(WhatsappOrder::class);
	}
}
