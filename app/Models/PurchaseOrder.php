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
 * Class PurchaseOrder
 * 
 * @property string $id
 * @property string $po_number
 * @property string $tenant_id
 * @property string|null $store_id
 * @property string|null $supplier_id
 * @property string $status
 * @property float|null $total_amount
 * @property bool $is_auto_generated
 * @property int|null $created_by
 * @property int|null $approved_by
 * @property Carbon $created_at
 * @property Carbon|null $sent_at
 * @property Carbon|null $expected_delivery_date
 * @property Carbon|null $received_at
 * @property string|null $notes
 * @property bool $whatsapp_sent
 * 
 * @property User|null $user
 * @property Store|null $store
 * @property Supplier|null $supplier
 * @property Tenant $tenant
 * @property Collection|PurchaseOrderItem[] $purchase_order_items
 * @property Collection|StockBatch[] $stock_batches
 *
 * @package App\Models
 */
class PurchaseOrder extends Model
{
	use HasUuids;

	protected $table = 'purchase_orders';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'total_amount' => 'float',
		'is_auto_generated' => 'bool',
		'created_by' => 'int',
		'approved_by' => 'int',
		'sent_at' => 'datetime',
		'expected_delivery_date' => 'datetime',
		'received_at' => 'datetime',
		'whatsapp_sent' => 'bool'
	];

	protected $fillable = [
		'po_number',
		'tenant_id',
		'store_id',
		'supplier_id',
		'status',
		'total_amount',
		'is_auto_generated',
		'created_by',
		'approved_by',
		'sent_at',
		'expected_delivery_date',
		'received_at',
		'notes',
		'whatsapp_sent'
	];

	public function user()
	{
		return $this->belongsTo(User::class, 'created_by');
	}

	public function store()
	{
		return $this->belongsTo(Store::class);
	}

	public function supplier()
	{
		return $this->belongsTo(Supplier::class);
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function purchase_order_items()
	{
		return $this->hasMany(PurchaseOrderItem::class, 'po_id');
	}

	public function stock_batches()
	{
		return $this->hasMany(StockBatch::class);
	}
}
