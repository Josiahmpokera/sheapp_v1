<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class StockCountItem
 * 
 * @property string $id
 * @property string $stock_count_id
 * @property string $product_id
 * @property string|null $variant_id
 * @property string|null $batch_id
 * @property float $expected_quantity
 * @property float|null $counted_quantity
 * @property float|null $variance
 * @property float|null $unit_cost
 * @property float|null $variance_value
 * @property string|null $variance_reason
 * @property string|null $notes
 * @property int|null $counted_by
 * @property Carbon|null $counted_at
 * @property bool $is_reconciled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property StockCount $stock_count
 * @property Product $product
 * @property ProductVariant|null $variant
 * @property StockBatch|null $batch
 * @property User|null $counter
 *
 * @package App\Models
 */
class StockCountItem extends Model
{
    use HasUuids;

    protected $table = 'stock_count_items';
    public $incrementing = false;
    protected $keyType = 'string';

    // Common variance reasons
    const REASON_THEFT = 'theft';
    const REASON_DAMAGE = 'damage';
    const REASON_EXPIRY = 'expiry';
    const REASON_MISCOUNT = 'miscount';
    const REASON_MISSING_RECEIPT = 'missing_receipt';
    const REASON_UNRECORDED_SALE = 'unrecorded_sale';
    const REASON_OTHER = 'other';

    protected $casts = [
        'expected_quantity' => 'float',
        'counted_quantity' => 'float',
        'variance' => 'float',
        'unit_cost' => 'float',
        'variance_value' => 'float',
        'is_reconciled' => 'bool',
        'counted_at' => 'datetime',
    ];

    protected $fillable = [
        'stock_count_id',
        'product_id',
        'variant_id',
        'batch_id',
        'expected_quantity',
        'counted_quantity',
        'variance',
        'unit_cost',
        'variance_value',
        'variance_reason',
        'notes',
        'counted_by',
        'counted_at',
        'is_reconciled',
    ];

    public function stock_count()
    {
        return $this->belongsTo(StockCount::class, 'stock_count_id');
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

    public function counter()
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    /**
     * Get available variance reasons
     */
    public static function getVarianceReasons(): array
    {
        return [
            self::REASON_THEFT => 'Theft/Shrinkage',
            self::REASON_DAMAGE => 'Damage',
            self::REASON_EXPIRY => 'Expiry/Obsolete',
            self::REASON_MISCOUNT => 'Previous Miscount',
            self::REASON_MISSING_RECEIPT => 'Missing Receipt',
            self::REASON_UNRECORDED_SALE => 'Unrecorded Sale',
            self::REASON_OTHER => 'Other',
        ];
    }

    /**
     * Record a count
     */
    public function recordCount(float $quantity, ?int $countedBy = null, ?string $notes = null): void
    {
        $variance = $quantity - $this->expected_quantity;
        $varianceValue = $variance * ($this->unit_cost ?? 0);

        $this->update([
            'counted_quantity' => $quantity,
            'variance' => $variance,
            'variance_value' => $varianceValue,
            'counted_by' => $countedBy,
            'counted_at' => now(),
            'notes' => $notes,
        ]);

        // Update parent count statistics
        $this->stock_count->recalculateSummary();
    }

    /**
     * Check if item has variance
     */
    public function hasVariance(): bool
    {
        return $this->variance !== null && $this->variance != 0;
    }

    /**
     * Check if item is over
     */
    public function isOver(): bool
    {
        return $this->variance !== null && $this->variance > 0;
    }

    /**
     * Check if item is short
     */
    public function isShort(): bool
    {
        return $this->variance !== null && $this->variance < 0;
    }

    /**
     * Scope uncounted items
     */
    public function scopeUncounted($query)
    {
        return $query->whereNull('counted_quantity');
    }

    /**
     * Scope counted items
     */
    public function scopeCounted($query)
    {
        return $query->whereNotNull('counted_quantity');
    }

    /**
     * Scope items with variance
     */
    public function scopeWithVariance($query)
    {
        return $query->whereNotNull('variance')->where('variance', '!=', 0);
    }

    /**
     * Scope unreconciled items
     */
    public function scopeUnreconciled($query)
    {
        return $query->where('is_reconciled', false);
    }
}
