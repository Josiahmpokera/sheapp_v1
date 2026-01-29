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
 * Class CreditTerm
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $term_name
 * @property int $duration_days
 * @property float $interest_rate
 * @property int $minimum_credit_score
 * @property float|null $maximum_amount
 * @property string|null $payment_frequency
 * @property bool $is_active
 * @property Carbon $created_at
 * 
 * @property Tenant $tenant
 * @property Collection|CreditSale[] $credit_sales
 *
 * @package App\Models
 */
class CreditTerm extends Model
{
	use HasUuids;

	protected $table = 'credit_terms';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'duration_days' => 'int',
		'interest_rate' => 'float',
		'minimum_credit_score' => 'int',
		'maximum_amount' => 'float',
		'is_active' => 'bool'
	];

	protected $fillable = [
		'tenant_id',
		'term_name',
		'duration_days',
		'interest_rate',
		'minimum_credit_score',
		'maximum_amount',
		'payment_frequency',
		'is_active'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function credit_sales()
	{
		return $this->hasMany(CreditSale::class);
	}
}
