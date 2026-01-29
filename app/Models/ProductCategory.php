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
 * Class ProductCategory
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $category_name
 * @property string|null $parent_category_id
 * @property string|null $description
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon $created_at
 * 
 * @property ProductCategory|null $product_category
 * @property Tenant $tenant
 * @property Collection|ProductCategory[] $product_categories
 * @property Collection|Product[] $products
 *
 * @package App\Models
 */
class ProductCategory extends Model
{
	use HasUuids;

	protected $table = 'product_categories';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'sort_order' => 'int',
		'is_active' => 'bool'
	];

	protected $fillable = [
		'tenant_id',
		'category_name',
		'parent_category_id',
		'description',
		'sort_order',
		'is_active'
	];

	public function product_category()
	{
		return $this->belongsTo(ProductCategory::class, 'parent_category_id');
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function product_categories()
	{
		return $this->hasMany(ProductCategory::class, 'parent_category_id');
	}

	public function products()
	{
		return $this->hasMany(Product::class, 'category_id');
	}
}
