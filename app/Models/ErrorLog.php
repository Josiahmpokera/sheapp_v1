<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ErrorLog
 * 
 * @property string $id
 * @property string|null $tenant_id
 * @property string|null $error_type
 * @property string|null $error_message
 * @property string|null $stack_trace
 * @property array|null $context
 * @property string|null $severity
 * @property Carbon $created_at
 * @property bool $resolved
 * @property Carbon|null $resolved_at
 * 
 * @property Tenant|null $tenant
 *
 * @package App\Models
 */
class ErrorLog extends Model
{
	use HasUuids;

	protected $table = 'error_logs';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'context' => 'json',
		'resolved' => 'bool',
		'resolved_at' => 'datetime'
	];

	protected $fillable = [
		'tenant_id',
		'error_type',
		'error_message',
		'stack_trace',
		'context',
		'severity',
		'resolved',
		'resolved_at'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
