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
 * Class Store
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $store_name
 * @property string|null $store_code
 * @property string|null $address
 * @property string|null $region
 * @property string|null $district
 * @property float|null $gps_latitude
 * @property float|null $gps_longitude
 * @property string|null $phone_number
 * @property bool $is_primary
 * @property bool $is_active
 * @property Carbon|null $last_sync_at
 * @property int $offline_queue_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Tenant $tenant
 * @property Collection|DailySalesSummary[] $daily_sales_summaries
 * @property Collection|Expense[] $expenses
 * @property Collection|Inventory[] $inventories
 * @property Collection|InventoryPrediction[] $inventory_predictions
 * @property Collection|InventoryTransaction[] $inventory_transactions
 * @property Collection|InventoryTransfer[] $inventory_transfers
 * @property Collection|OfflineSyncQueue[] $offline_sync_queues
 * @property Collection|PettyCashTransaction[] $petty_cash_transactions
 * @property Collection|ProductPerformance[] $product_performances
 * @property Collection|PurchaseOrder[] $purchase_orders
 * @property Collection|Sale[] $sales
 * @property Collection|SalesPattern[] $sales_patterns
 * @property Collection|StaffPerformance[] $staff_performances
 * @property Collection|StockBatch[] $stock_batches
 * @property Collection|User[] $users
 * @property Collection|VoiceCommand[] $voice_commands
 *
 * @package App\Models
 */
class Store extends Model
{
	use HasUuids;

	protected $table = 'stores';
	public $incrementing = false;
	protected $keyType = 'string';

	protected $casts = [
		'gps_latitude' => 'float',
		'gps_longitude' => 'float',
		'is_primary' => 'bool',
		'is_active' => 'bool',
		'last_sync_at' => 'datetime',
		'offline_queue_count' => 'int'
	];

	protected $fillable = [
		'tenant_id',
		'store_name',
		'store_code',
		'address',
		'region',
		'district',
		'gps_latitude',
		'gps_longitude',
		'phone_number',
		'is_primary',
		'is_active',
		'last_sync_at',
		'offline_queue_count'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function daily_sales_summaries()
	{
		return $this->hasMany(DailySalesSummary::class);
	}

	public function expenses()
	{
		return $this->hasMany(Expense::class);
	}

	public function inventories()
	{
		return $this->hasMany(Inventory::class);
	}

	public function inventory_predictions()
	{
		return $this->hasMany(InventoryPrediction::class);
	}

	public function inventory_transactions()
	{
		return $this->hasMany(InventoryTransaction::class);
	}

	public function inventory_transfers_to()
	{
		return $this->hasMany(InventoryTransfer::class, 'to_store_id');
	}

	public function inventory_transfers_from()
	{
		return $this->hasMany(InventoryTransfer::class, 'from_store_id');
	}

	/** Alias for inventory_transfers_to (backward compatibility). */
	public function inventory_transfers()
	{
		return $this->inventory_transfers_to();
	}

	public function offline_sync_queues()
	{
		return $this->hasMany(OfflineSyncQueue::class);
	}

	public function petty_cash_transactions()
	{
		return $this->hasMany(PettyCashTransaction::class);
	}

	public function product_performances()
	{
		return $this->hasMany(ProductPerformance::class);
	}

	public function purchase_orders()
	{
		return $this->hasMany(PurchaseOrder::class);
	}

	public function sales()
	{
		return $this->hasMany(Sale::class);
	}

	public function sales_patterns()
	{
		return $this->hasMany(SalesPattern::class);
	}

	public function staff_performances()
	{
		return $this->hasMany(StaffPerformance::class);
	}

	public function stock_batches()
	{
		return $this->hasMany(StockBatch::class);
	}

	public function users()
	{
		return $this->hasMany(User::class);
	}

	public function voice_commands()
	{
		return $this->hasMany(VoiceCommand::class);
	}

	public function user_store_access()
	{
		return $this->hasMany(UserStoreAccess::class);
	}

	/**
	 * Get users with explicit access to this store.
	 */
	public function users_with_access()
	{
		return $this->belongsToMany(User::class, 'user_store_access', 'store_id', 'user_id')
			->withPivot(['access_level', 'is_primary', 'is_active'])
			->wherePivot('is_active', true);
	}
}
