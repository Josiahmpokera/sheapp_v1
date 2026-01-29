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
 * Class GroupPurchase
 * 
 * @property string $id
 * @property string|null $organizer_tenant_id
 * @property string|null $supplier_id
 * @property string|null $product_id
 * @property float|null $target_quantity
 * @property float $current_quantity
 * @property float|null $unit_price
 * @property float|null $bulk_discount_percent
 * @property string $status
 * @property Carbon|null $deadline
 * @property Carbon $created_at
 * 
 * @property Tenant|null $tenant
 * @property Product|null $product
 * @property Supplier|null $supplier
 * @property Collection|GroupPurchaseParticipant[] $group_purchase_participants
 *
 * @package App\Models
 */
class GroupPurchase extends Model
{
	use HasUuids;

	protected $table = 'group_purchases';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'target_quantity' => 'float',
		'current_quantity' => 'float',
		'unit_price' => 'float',
		'bulk_discount_percent' => 'float',
		'deadline' => 'datetime'
	];

	protected $fillable = [
		'organizer_tenant_id',
		'supplier_id',
		'product_id',
		'target_quantity',
		'current_quantity',
		'unit_price',
		'bulk_discount_percent',
		'status',
		'deadline'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class, 'organizer_tenant_id');
	}

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function supplier()
	{
		return $this->belongsTo(Supplier::class);
	}

	public function group_purchase_participants()
	{
		return $this->hasMany(GroupPurchaseParticipant::class);
	}
}
