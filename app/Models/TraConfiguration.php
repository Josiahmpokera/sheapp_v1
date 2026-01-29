<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class TraConfiguration
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $efd_serial_number
 * @property string|null $vfd_serial_number
 * @property Carbon|null $registration_date
 * @property string|null $certificate_number
 * @property string|null $api_endpoint
 * @property array|null $api_credentials
 * @property bool $is_active
 * @property Carbon|null $last_submission_at
 * @property Carbon $created_at
 * 
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class TraConfiguration extends Model
{
	use HasUuids;

	protected $table = 'tra_configuration';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'registration_date' => 'datetime',
		'api_credentials' => 'json',
		'is_active' => 'bool',
		'last_submission_at' => 'datetime'
	];

	protected $fillable = [
		'tenant_id',
		'efd_serial_number',
		'vfd_serial_number',
		'registration_date',
		'certificate_number',
		'api_endpoint',
		'api_credentials',
		'is_active',
		'last_submission_at'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
