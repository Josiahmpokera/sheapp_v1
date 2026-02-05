<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class StockAdjustment
 * 
 * @property string $id
 * @property string $store_id
 * @property string $adjustment_number
 * @property string $adjustment_type
 * @property string $status
 * @property string|null $reason
 * @property string|null $notes
 * @property float $total_value_change
 * @property int $created_by
 * @property int|null $approved_by
 * @property string|null $stock_count_id
 * @property Carbon|null $approved_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Store $store
 * @property User $creator
 * @property User|null $approver
 * @property StockCount|null $stock_count
 * @property Collection|StockAdjustmentItem[] $items
 *
 * @package App\Models
 */
class StockAdjustment extends Model
{
    use HasUuids;

    protected $table = 'stock_adjustments';
    public $incrementing = false;
    protected $keyType = 'string';

    // Adjustment types
    const TYPE_DAMAGE = 'damage';
    const TYPE_THEFT = 'theft';
    const TYPE_EXPIRY = 'expiry';
    const TYPE_CORRECTION = 'correction';
    const TYPE_COUNT_VARIANCE = 'count_variance';
    const TYPE_RETURN_TO_SUPPLIER = 'return_to_supplier';
    const TYPE_FOUND = 'found';
    const TYPE_OTHER = 'other';

    // Statuses
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_COMPLETED = 'completed';

    protected $casts = [
        'total_value_change' => 'float',
        'approved_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $fillable = [
        'store_id',
        'adjustment_number',
        'adjustment_type',
        'status',
        'reason',
        'notes',
        'total_value_change',
        'created_by',
        'approved_by',
        'stock_count_id',
        'approved_at',
        'completed_at',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function stock_count()
    {
        return $this->belongsTo(StockCount::class, 'stock_count_id');
    }

    public function items()
    {
        return $this->hasMany(StockAdjustmentItem::class, 'adjustment_id');
    }

    /**
     * Get available adjustment types
     */
    public static function getAdjustmentTypes(): array
    {
        return [
            self::TYPE_DAMAGE => 'Damage',
            self::TYPE_THEFT => 'Theft/Shrinkage',
            self::TYPE_EXPIRY => 'Expiry/Obsolete',
            self::TYPE_CORRECTION => 'Correction/Error Fix',
            self::TYPE_COUNT_VARIANCE => 'Count Variance',
            self::TYPE_RETURN_TO_SUPPLIER => 'Return to Supplier',
            self::TYPE_FOUND => 'Found Stock',
            self::TYPE_OTHER => 'Other',
        ];
    }

    /**
     * Check if adjustment can be approved
     */
    public function canBeApproved(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if adjustment can be completed
     */
    public function canBeCompleted(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Scope by status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope pending adjustments
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope by adjustment type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('adjustment_type', $type);
    }

    /**
     * Scope by store
     */
    public function scopeForStore($query, string $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    /**
     * Generate next adjustment number
     */
    public static function generateAdjustmentNumber(string $storeId): string
    {
        $date = now()->format('Ymd');
        $prefix = 'ADJ-' . $date;
        
        $lastAdjustment = static::where('adjustment_number', 'like', $prefix . '%')
            ->orderBy('adjustment_number', 'desc')
            ->first();

        if ($lastAdjustment) {
            $lastNumber = (int) substr($lastAdjustment->adjustment_number, -4);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
