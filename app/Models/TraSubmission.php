<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class TraSubmission
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $submission_type
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property float|null $total_sales
 * @property float|null $total_vat
 * @property string $submission_status
 * @property array|null $submission_data
 * @property string|null $tra_reference
 * @property Carbon|null $submitted_at
 * @property array|null $response_data
 * @property Carbon $created_at
 * 
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class TraSubmission extends Model
{
	use HasUuids;

	protected $table = 'tra_submissions';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'period_start' => 'datetime',
		'period_end' => 'datetime',
		'total_sales' => 'float',
		'total_vat' => 'float',
		'submission_data' => 'json',
		'submitted_at' => 'datetime',
		'response_data' => 'json'
	];

	protected $fillable = [
		'tenant_id',
		'submission_type',
		'period_start',
		'period_end',
		'total_sales',
		'total_vat',
		'submission_status',
		'submission_data',
		'tra_reference',
		'submitted_at',
		'response_data'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
