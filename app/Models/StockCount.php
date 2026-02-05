<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class StockCount
 * 
 * @property string $id
 * @property string $store_id
 * @property string $count_number
 * @property string $count_type
 * @property string $status
 * @property string|null $category_id
 * @property string|null $location_filter
 * @property string|null $notes
 * @property int $total_items_expected
 * @property int $total_items_counted
 * @property int $items_with_variance
 * @property float $total_variance_value
 * @property int $created_by
 * @property int|null $completed_by
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Store $store
 * @property ProductCategory|null $category
 * @property User $creator
 * @property User|null $completer
 * @property Collection|StockCountItem[] $items
 * @property Collection|StockAdjustment[] $adjustments
 *
 * @package App\Models
 */
class StockCount extends Model
{
    use HasUuids;

    protected $table = 'stock_counts';
    public $incrementing = false;
    protected $keyType = 'string';

    // Count types
    const TYPE_FULL = 'full';           // Full physical inventory
    const TYPE_CYCLE = 'cycle';         // Regular cycle count
    const TYPE_SPOT = 'spot';           // Quick spot check
    const TYPE_CATEGORY = 'category';   // Category-specific count

    // Statuses
    const STATUS_DRAFT = 'draft';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_RECONCILED = 'reconciled';

    protected $casts = [
        'total_items_expected' => 'int',
        'total_items_counted' => 'int',
        'items_with_variance' => 'int',
        'total_variance_value' => 'float',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $fillable = [
        'store_id',
        'count_number',
        'count_type',
        'status',
        'category_id',
        'location_filter',
        'notes',
        'total_items_expected',
        'total_items_counted',
        'items_with_variance',
        'total_variance_value',
        'created_by',
        'completed_by',
        'started_at',
        'completed_at',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function items()
    {
        return $this->hasMany(StockCountItem::class, 'stock_count_id');
    }

    public function adjustments()
    {
        return $this->hasMany(StockAdjustment::class, 'stock_count_id');
    }

    /**
     * Get available count types
     */
    public static function getCountTypes(): array
    {
        return [
            self::TYPE_FULL => 'Full Physical Inventory',
            self::TYPE_CYCLE => 'Cycle Count',
            self::TYPE_SPOT => 'Spot Check',
            self::TYPE_CATEGORY => 'Category Count',
        ];
    }

    /**
     * Check if count can be started
     */
    public function canBeStarted(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Check if count can be completed
     */
    public function canBeCompleted(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    /**
     * Check if count can be reconciled
     */
    public function canBeReconciled(): bool
    {
        return $this->status === self::STATUS_COMPLETED && $this->items_with_variance > 0;
    }

    /**
     * Get completion percentage
     */
    public function getCompletionPercentage(): float
    {
        if ($this->total_items_expected === 0) {
            return 0;
        }
        return round(($this->total_items_counted / $this->total_items_expected) * 100, 2);
    }

    /**
     * Scope by status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope in progress counts
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    /**
     * Scope by count type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('count_type', $type);
    }

    /**
     * Scope by store
     */
    public function scopeForStore($query, string $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    /**
     * Generate next count number
     */
    public static function generateCountNumber(string $storeId): string
    {
        $date = now()->format('Ymd');
        $prefix = 'CNT-' . $date;
        
        $lastCount = static::where('count_number', 'like', $prefix . '%')
            ->orderBy('count_number', 'desc')
            ->first();

        if ($lastCount) {
            $lastNumber = (int) substr($lastCount->count_number, -4);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Recalculate summary statistics
     */
    public function recalculateSummary(): void
    {
        $counted = $this->items()->whereNotNull('counted_quantity')->count();
        $withVariance = $this->items()->whereNotNull('variance')->where('variance', '!=', 0)->count();
        $totalVarianceValue = $this->items()->sum('variance_value') ?? 0;

        $this->update([
            'total_items_counted' => $counted,
            'items_with_variance' => $withVariance,
            'total_variance_value' => $totalVarianceValue,
        ]);
    }
}
