<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ProductBorrowing
 * 
 * @property string $id
 * @property string|null $borrower_tenant_id
 * @property string|null $lender_tenant_id
 * @property string|null $product_id
 * @property float $quantity_borrowed
 * @property float|null $unit_price
 * @property float|null $total_amount
 * @property string $status
 * @property Carbon $borrowed_at
 * @property Carbon|null $due_date
 * @property Carbon|null $returned_at
 * @property Carbon|null $settled_at
 * 
 * @property Tenant|null $tenant
 * @property Product|null $product
 *
 * @package App\Models
 */
class ProductBorrowing extends Model
{
	use HasUuids;

	protected $table = 'product_borrowing';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'quantity_borrowed' => 'float',
		'unit_price' => 'float',
		'total_amount' => 'float',
		'borrowed_at' => 'datetime',
		'due_date' => 'datetime',
		'returned_at' => 'datetime',
		'settled_at' => 'datetime'
	];

	protected $fillable = [
		'borrower_tenant_id',
		'lender_tenant_id',
		'product_id',
		'quantity_borrowed',
		'unit_price',
		'total_amount',
		'status',
		'borrowed_at',
		'due_date',
		'returned_at',
		'settled_at'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class, 'lender_tenant_id');
	}

	public function product()
	{
		return $this->belongsTo(Product::class);
	}
}
