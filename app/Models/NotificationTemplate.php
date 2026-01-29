<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class NotificationTemplate
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string $template_name
 * @property string|null $template_type
 * @property string|null $trigger_event
 * @property string $message_template
 * @property string $language
 * @property bool $is_active
 * @property Carbon $created_at
 * 
 * @property Tenant $tenant
 *
 * @package App\Models
 */
class NotificationTemplate extends Model
{
	use HasUuids;

	protected $table = 'notification_templates';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'is_active' => 'bool'
	];

	protected $fillable = [
		'tenant_id',
		'template_name',
		'template_type',
		'trigger_event',
		'message_template',
		'language',
		'is_active'
	];

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}
}
