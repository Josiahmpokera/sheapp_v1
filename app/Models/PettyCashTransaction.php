<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class PettyCashTransaction
 * 
 * @property string $id
 * @property string $store_id
 * @property string $transaction_type
 * @property float $amount
 * @property float|null $balance_before
 * @property float|null $balance_after
 * @property string|null $description
 * @property string|null $category_id
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property int|null $approved_by
 * 
 * @property User|null $user
 * @property ExpenseCategory|null $expense_category
 * @property Store $store
 *
 * @package App\Models
 */
class PettyCashTransaction extends Model
{
	use HasUuids;

	protected $table = 'petty_cash_transactions';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'amount' => 'float',
		'balance_before' => 'float',
		'balance_after' => 'float',
		'created_by' => 'int',
		'approved_by' => 'int'
	];

	protected $fillable = [
		'store_id',
		'transaction_type',
		'amount',
		'balance_before',
		'balance_after',
		'description',
		'category_id',
		'created_by',
		'approved_by'
	];

	public function user()
	{
		return $this->belongsTo(User::class, 'created_by');
	}

	public function expense_category()
	{
		return $this->belongsTo(ExpenseCategory::class, 'category_id');
	}

	public function store()
	{
		return $this->belongsTo(Store::class);
	}
}
