<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class GroupPurchaseParticipant
 * 
 * @property string $id
 * @property string $group_purchase_id
 * @property string|null $participant_tenant_id
 * @property float|null $quantity_committed
 * @property float $amount_paid
 * @property string $status
 * @property Carbon $joined_at
 * 
 * @property GroupPurchase $group_purchase
 * @property Tenant|null $tenant
 *
 * @package App\Models
 */
class GroupPurchaseParticipant extends Model
{
	use HasUuids;

	protected $table = 'group_purchase_participants';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'quantity_committed' => 'float',
		'amount_paid' => 'float',
		'joined_at' => 'datetime'
	];

	protected $fillable = [
		'group_purchase_id',
		'participant_tenant_id',
		'quantity_committed',
		'amount_paid',
		'status',
		'joined_at'
	];

	public function group_purchase()
	{
		return $this->belongsTo(GroupPurchase::class);
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class, 'participant_tenant_id');
	}
}
