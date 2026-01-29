<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class TaxReport
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $report_period
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property float|null $gross_sales
 * @property float|null $exempt_sales
 * @property float|null $taxable_sales
 * @property float|null $vat_collected
 * @property float|null $vat_payable
 * @property Carbon $generated_at
 * @property int|null $generated_by
 * 
 * @property User|null $user
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class TaxReport extends Model
{
	use HasUuids;

	protected $table = 'tax_reports';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'period_start' => 'datetime',
		'period_end' => 'datetime',
		'gross_sales' => 'float',
		'exempt_sales' => 'float',
		'taxable_sales' => 'float',
		'vat_collected' => 'float',
		'vat_payable' => 'float',
		'generated_at' => 'datetime',
		'generated_by' => 'int'
	];

	protected $fillable = [
		'tenant_id',
		'report_period',
		'period_start',
		'period_end',
		'gross_sales',
		'exempt_sales',
		'taxable_sales',
		'vat_collected',
		'vat_payable',
		'generated_at',
		'generated_by'
	];

	public function user()
	{
		return $this->belongsTo(User::class, 'generated_by');
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
