<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class StockAdjustmentItem
 * 
 * @property string $id
 * @property string $adjustment_id
 * @property string $product_id
 * @property string|null $variant_id
 * @property string|null $batch_id
 * @property float $quantity_before
 * @property float $quantity_change
 * @property float $quantity_after
 * @property float|null $unit_cost
 * @property float|null $value_change
 * @property string|null $item_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property StockAdjustment $adjustment
 * @property Product $product
 * @property ProductVariant|null $variant
 * @property StockBatch|null $batch
 *
 * @package App\Models
 */
class StockAdjustmentItem extends Model
{
    use HasUuids;

    protected $table = 'stock_adjustment_items';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $casts = [
        'quantity_before' => 'float',
        'quantity_change' => 'float',
        'quantity_after' => 'float',
        'unit_cost' => 'float',
        'value_change' => 'float',
    ];

    protected $fillable = [
        'adjustment_id',
        'product_id',
        'variant_id',
        'batch_id',
        'quantity_before',
        'quantity_change',
        'quantity_after',
        'unit_cost',
        'value_change',
        'item_reason',
    ];

    public function adjustment()
    {
        return $this->belongsTo(StockAdjustment::class, 'adjustment_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function batch()
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }

    /**
     * Calculate value change based on quantity and cost
     */
    public function calculateValueChange(): float
    {
        return $this->quantity_change * ($this->unit_cost ?? 0);
    }

    /**
     * Check if this is a stock increase
     */
    public function isIncrease(): bool
    {
        return $this->quantity_change > 0;
    }

    /**
     * Check if this is a stock decrease
     */
    public function isDecrease(): bool
    {
        return $this->quantity_change < 0;
    }
}
