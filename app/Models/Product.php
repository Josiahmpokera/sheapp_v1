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
 * Class Product
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $category_id
 * @property string $product_name
 * @property string|null $product_code
 * @property string|null $barcode
 * @property string|null $barcode_source
 * @property string|null $qr_code_image_url
 * @property string|null $description
 * @property string|null $unit_of_measure
 * @property float $cost_price
 * @property float $selling_price
 * @property float|null $minimum_price
 * @property float $tax_rate
 * @property bool $is_active
 * @property bool $is_service
 * @property bool $track_inventory
 * @property string|null $search_terms
 * @property string|null $image_url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property ProductCategory|null $product_category
 * @property Tenant $tenant
 * @property Collection|DailySalesSummary[] $daily_sales_summaries
 * @property Collection|GroupPurchase[] $group_purchases
 * @property Collection|Inventory[] $inventories
 * @property Collection|InventoryPrediction[] $inventory_predictions
 * @property Collection|InventoryTransaction[] $inventory_transactions
 * @property Collection|InventoryTransferItem[] $inventory_transfer_items
 * @property Collection|LoyaltyReward[] $loyalty_rewards
 * @property Collection|NetworkInventoryShare[] $network_inventory_shares
 * @property Collection|ProductBorrowing[] $product_borrowings
 * @property Collection|ProductPerformance[] $product_performances
 * @property Collection|PurchaseOrderItem[] $purchase_order_items
 * @property Collection|SaleItem[] $sale_items
 * @property Collection|SalesPattern[] $sales_patterns
 * @property Collection|StockBatch[] $stock_batches
 * @property Collection|Supplier[] $suppliers
 *
 * @package App\Models
 */
class Product extends Model
{
	use HasUuids;

	protected $table = 'products';
	public $incrementing = false;
	protected $keyType = 'string';

	protected $casts = [
		'cost_price' => 'float',
		'selling_price' => 'float',
		'minimum_price' => 'float',
		'tax_rate' => 'float',
		'is_active' => 'bool',
		'is_service' => 'bool',
		'track_inventory' => 'bool'
	];

	protected $fillable = [
		'tenant_id',
		'category_id',
		'product_name',
		'product_code',
		'barcode',
		'barcode_source',
		'qr_code_image_url',
		'description',
		'unit_of_measure',
		'cost_price',
		'selling_price',
		'minimum_price',
		'tax_rate',
		'is_active',
		'is_service',
		'track_inventory',
		'search_terms',
		'image_url'
	];

	public function product_category()
	{
		return $this->belongsTo(ProductCategory::class, 'category_id');
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function daily_sales_summaries()
	{
		return $this->hasMany(DailySalesSummary::class, 'top_selling_product_id');
	}

	public function group_purchases()
	{
		return $this->hasMany(GroupPurchase::class);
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

	public function inventory_transfer_items()
	{
		return $this->hasMany(InventoryTransferItem::class);
	}

	public function loyalty_rewards()
	{
		return $this->hasMany(LoyaltyReward::class);
	}

	public function network_inventory_shares()
	{
		return $this->hasMany(NetworkInventoryShare::class);
	}

	public function product_borrowings()
	{
		return $this->hasMany(ProductBorrowing::class);
	}

	public function product_performances()
	{
		return $this->hasMany(ProductPerformance::class);
	}

	public function purchase_order_items()
	{
		return $this->hasMany(PurchaseOrderItem::class);
	}

	public function sale_items()
	{
		return $this->hasMany(SaleItem::class);
	}

	public function sales_patterns()
	{
		return $this->hasMany(SalesPattern::class);
	}

	public function stock_batches()
	{
		return $this->hasMany(StockBatch::class);
	}

	public function suppliers()
	{
		return $this->belongsToMany(Supplier::class, 'supplier_products')
					->withPivot('id', 'supplier_product_code', 'unit_price', 'minimum_order_quantity', 'lead_time_days', 'is_preferred', 'last_price_update');
	}

	public function variants()
	{
		return $this->hasMany(ProductVariant::class);
	}

	public function stock_adjustments()
	{
		return $this->hasManyThrough(StockAdjustment::class, StockAdjustmentItem::class, 'product_id', 'id', 'id', 'adjustment_id');
	}

	public function stock_count_items()
	{
		return $this->hasMany(StockCountItem::class);
	}

	/**
	 * Check if product has variants
	 */
	public function hasVariants(): bool
	{
		return $this->variants()->exists();
	}

	/**
	 * Get total stock across all stores
	 */
	public function getTotalStockAttribute(): float
	{
		return $this->inventories()->sum('quantity_on_hand');
	}

	/**
	 * Get profit margin percentage
	 */
	public function getProfitMarginAttribute(): float
	{
		if ($this->cost_price <= 0) {
			return 0;
		}
		return round((($this->selling_price - $this->cost_price) / $this->cost_price) * 100, 2);
	}

	/**
	 * Scope active products
	 */
	public function scopeActive($query)
	{
		return $query->where('is_active', true);
	}

	/**
	 * Scope products that track inventory
	 */
	public function scopeTrackingInventory($query)
	{
		return $query->where('track_inventory', true);
	}

	/**
	 * Scope products by tenant
	 */
	public function scopeForTenant($query, string $tenantId)
	{
		return $query->where('tenant_id', $tenantId);
	}
}
