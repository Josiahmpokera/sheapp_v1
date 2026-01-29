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
 * Class BankConnection
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $bank_name
 * @property string|null $account_number
 * @property string|null $account_type
 * @property string $connection_status
 * @property array|null $api_credentials
 * @property Carbon|null $last_sync_at
 * @property Carbon $created_at
 * 
 * @property Tenant $tenant
 * @property Collection|LoanApplication[] $loan_applications
 *
 * @package App\Models
 */
class BankConnection extends Model
{
	use HasUuids;

	protected $table = 'bank_connections';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'api_credentials' => 'json',
		'last_sync_at' => 'datetime'
	];

	protected $fillable = [
		'tenant_id',
		'bank_name',
		'account_number',
		'account_type',
		'connection_status',
		'api_credentials',
		'last_sync_at'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function loan_applications()
	{
		return $this->hasMany(LoanApplication::class);
	}
}
