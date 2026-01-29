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
 * Class Supplier
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $supplier_name
 * @property string|null $contact_person
 * @property string|null $phone_number
 * @property string|null $whatsapp_number
 * @property string|null $email
 * @property string|null $address
 * @property string|null $payment_terms
 * @property float|null $credit_limit
 * @property float|null $rating
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Tenant $tenant
 * @property Collection|GroupPurchase[] $group_purchases
 * @property Collection|PurchaseOrder[] $purchase_orders
 * @property Collection|Product[] $products
 *
 * @package App\Models
 */
class Supplier extends Model
{
	use HasUuids;

	protected $table = 'suppliers';
	public $incrementing = false;
	protected $keyType = 'string';

	protected $casts = [
		'credit_limit' => 'float',
		'rating' => 'float',
		'is_active' => 'bool'
	];

	protected $fillable = [
		'tenant_id',
		'supplier_name',
		'contact_person',
		'phone_number',
		'whatsapp_number',
		'email',
		'address',
		'payment_terms',
		'credit_limit',
		'rating',
		'is_active'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function group_purchases()
	{
		return $this->hasMany(GroupPurchase::class);
	}

	public function purchase_orders()
	{
		return $this->hasMany(PurchaseOrder::class);
	}

	public function products()
	{
		return $this->belongsToMany(Product::class, 'supplier_products')
					->withPivot('id', 'supplier_product_code', 'unit_price', 'minimum_order_quantity', 'lead_time_days', 'is_preferred', 'last_price_update');
	}
}
