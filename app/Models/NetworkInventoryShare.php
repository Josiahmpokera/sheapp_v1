<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class NetworkInventoryShare
 * 
 * @property string $id
 * @property string $owner_tenant_id
 * @property string|null $product_id
 * @property float|null $available_quantity
 * @property float|null $price
 * @property bool $is_available_for_sharing
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Tenant $tenant
 * @property Product|null $product
 *
 * @package App\Models
 */
class NetworkInventoryShare extends Model
{
	use HasUuids;

	protected $table = 'network_inventory_shares';
	public $incrementing = false;
	protected $keyType = 'string';

	protected $casts = [
		'available_quantity' => 'float',
		'price' => 'float',
		'is_available_for_sharing' => 'bool'
	];

	protected $fillable = [
		'owner_tenant_id',
		'product_id',
		'available_quantity',
		'price',
		'is_available_for_sharing'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class, 'owner_tenant_id');
	}

	public function product()
	{
		return $this->belongsTo(Product::class);
	}
}
