<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Expense
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $store_id
 * @property string|null $category_id
 * @property string $expense_name
 * @property float $amount
 * @property Carbon $expense_date
 * @property string|null $payment_method_id
 * @property string|null $vendor_name
 * @property string|null $receipt_image_url
 * @property string|null $notes
 * @property bool $is_recurring
 * @property string|null $recurrence_frequency
 * @property bool $is_business_expense
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * 
 * @property User|null $user
 * @property ExpenseCategory|null $expense_category
 * @property PaymentMethod|null $payment_method
 * @property Store|null $store
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class Expense extends Model
{
	use HasUuids;

	protected $table = 'expenses';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'amount' => 'float',
		'expense_date' => 'datetime',
		'is_recurring' => 'bool',
		'is_business_expense' => 'bool',
		'created_by' => 'int',
		'approved_by' => 'int',
		'approved_at' => 'datetime'
	];

	protected $fillable = [
		'tenant_id',
		'store_id',
		'category_id',
		'expense_name',
		'amount',
		'expense_date',
		'payment_method_id',
		'vendor_name',
		'receipt_image_url',
		'notes',
		'is_recurring',
		'recurrence_frequency',
		'is_business_expense',
		'created_by',
		'approved_by',
		'approved_at'
	];

	public function user()
	{
		return $this->belongsTo(User::class, 'created_by');
	}

	public function expense_category()
	{
		return $this->belongsTo(ExpenseCategory::class, 'category_id');
	}

	public function payment_method()
	{
		return $this->belongsTo(PaymentMethod::class);
	}

	public function store()
	{
		return $this->belongsTo(Store::class);
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
