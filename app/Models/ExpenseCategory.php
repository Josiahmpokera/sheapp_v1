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
 * Class ExpenseCategory
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $category_name
 * @property string|null $category_type
 * @property string|null $parent_category_id
 * @property bool $is_active
 * @property Carbon $created_at
 * 
 * @property ExpenseCategory|null $expense_category
 * @property Tenant $tenant
 * @property Collection|ExpenseCategory[] $expense_categories
 * @property Collection|Expense[] $expenses
 * @property Collection|PettyCashTransaction[] $petty_cash_transactions
 *
 * @package App\Models
 */
class ExpenseCategory extends Model
{
	use HasUuids;

	protected $table = 'expense_categories';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'is_active' => 'bool'
	];

	protected $fillable = [
		'tenant_id',
		'category_name',
		'category_type',
		'parent_category_id',
		'is_active'
	];

	public function expense_category()
	{
		return $this->belongsTo(ExpenseCategory::class, 'parent_category_id');
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function expense_categories()
	{
		return $this->hasMany(ExpenseCategory::class, 'parent_category_id');
	}

	public function expenses()
	{
		return $this->hasMany(Expense::class, 'category_id');
	}

	public function petty_cash_transactions()
	{
		return $this->hasMany(PettyCashTransaction::class, 'category_id');
	}
}
