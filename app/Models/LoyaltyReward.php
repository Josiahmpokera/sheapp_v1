<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class LoyaltyReward
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $reward_name
 * @property string|null $reward_type
 * @property int $points_required
 * @property float|null $reward_value
 * @property string|null $product_id
 * @property bool $is_active
 * @property Carbon $created_at
 * 
 * @property Product|null $product
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class LoyaltyReward extends Model
{
	use HasUuids;

	protected $table = 'loyalty_rewards';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'points_required' => 'int',
		'reward_value' => 'float',
		'is_active' => 'bool'
	];

	protected $fillable = [
		'tenant_id',
		'reward_name',
		'reward_type',
		'points_required',
		'reward_value',
		'product_id',
		'is_active'
	];

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
