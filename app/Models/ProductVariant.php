<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ProductVariant
 * 
 * @property string $id
 * @property string $product_id
 * @property string $variant_name
 * @property string $variant_type
 * @property string|null $sku
 * @property string|null $barcode
 * @property float|null $cost_price
 * @property float|null $selling_price
 * @property float|null $weight
 * @property string|null $weight_unit
 * @property array|null $attributes
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Product $product
 * @property Collection|Inventory[] $inventories
 *
 * @package App\Models
 */
class ProductVariant extends Model
{
    use HasUuids;

    protected $table = 'product_variants';
    public $incrementing = false;
    protected $keyType = 'string';

    // Variant types
    const TYPE_SIZE = 'size';
    const TYPE_COLOR = 'color';
    const TYPE_MATERIAL = 'material';
    const TYPE_VOLUME = 'volume';
    const TYPE_WEIGHT = 'weight';
    const TYPE_FLAVOR = 'flavor';
    const TYPE_PACK_SIZE = 'pack_size';

    protected $casts = [
        'cost_price' => 'float',
        'selling_price' => 'float',
        'weight' => 'float',
        'attributes' => 'array',
        'is_active' => 'bool',
        'sort_order' => 'int',
    ];

    protected $fillable = [
        'product_id',
        'variant_name',
        'variant_type',
        'sku',
        'barcode',
        'cost_price',
        'selling_price',
        'weight',
        'weight_unit',
        'attributes',
        'is_active',
        'sort_order',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function inventories()
    {
        return $this->hasMany(Inventory::class, 'variant_id');
    }

    public function stock_batches()
    {
        return $this->hasMany(StockBatch::class, 'variant_id');
    }

    /**
     * Get effective cost price (variant or parent product)
     */
    public function getEffectiveCostPrice(): float
    {
        return $this->cost_price ?? $this->product->cost_price;
    }

    /**
     * Get effective selling price (variant or parent product)
     */
    public function getEffectiveSellingPrice(): float
    {
        return $this->selling_price ?? $this->product->selling_price;
    }

    /**
     * Get full display name (Product Name - Variant Name)
     */
    public function getFullNameAttribute(): string
    {
        return $this->product->product_name . ' - ' . $this->variant_name;
    }

    /**
     * Scope for active variants
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope by variant type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('variant_type', $type);
    }

    /**
     * Get available variant types
     */
    public static function getVariantTypes(): array
    {
        return [
            self::TYPE_SIZE => 'Size',
            self::TYPE_COLOR => 'Color',
            self::TYPE_MATERIAL => 'Material',
            self::TYPE_VOLUME => 'Volume',
            self::TYPE_WEIGHT => 'Weight',
            self::TYPE_FLAVOR => 'Flavor',
            self::TYPE_PACK_SIZE => 'Pack Size',
        ];
    }
}
