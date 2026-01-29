<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Notification
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $recipient_type
 * @property string|null $recipient_id
 * @property string|null $recipient_phone
 * @property string|null $notification_type
 * @property string|null $subject
 * @property string $message
 * @property string $status
 * @property int $priority
 * @property Carbon|null $scheduled_for
 * @property Carbon|null $sent_at
 * @property Carbon|null $delivered_at
 * @property string|null $error_message
 * @property int $retry_count
 * @property Carbon $created_at
 * 
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class Notification extends Model
{
	use HasUuids;

	protected $table = 'notifications';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'priority' => 'int',
		'scheduled_for' => 'datetime',
		'sent_at' => 'datetime',
		'delivered_at' => 'datetime',
		'retry_count' => 'int'
	];

	protected $fillable = [
		'tenant_id',
		'recipient_type',
		'recipient_id',
		'recipient_phone',
		'notification_type',
		'subject',
		'message',
		'status',
		'priority',
		'scheduled_for',
		'sent_at',
		'delivered_at',
		'error_message',
		'retry_count'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
