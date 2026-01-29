<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class MobileMoneyReconciliation
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $provider
 * @property Carbon $reconciliation_date
 * @property float|null $statement_balance
 * @property float|null $system_balance
 * @property float|null $difference
 * @property int|null $transaction_count
 * @property int|null $reconciled_by
 * @property string $status
 * @property string|null $notes
 * @property Carbon $created_at
 * 
 * @property User|null $user
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class MobileMoneyReconciliation extends Model
{
	use HasUuids;

	protected $table = 'mobile_money_reconciliation';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'reconciliation_date' => 'datetime',
		'statement_balance' => 'float',
		'system_balance' => 'float',
		'difference' => 'float',
		'transaction_count' => 'int',
		'reconciled_by' => 'int'
	];

	protected $fillable = [
		'tenant_id',
		'provider',
		'reconciliation_date',
		'statement_balance',
		'system_balance',
		'difference',
		'transaction_count',
		'reconciled_by',
		'status',
		'notes'
	];

	public function user()
	{
		return $this->belongsTo(User::class, 'reconciled_by');
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
