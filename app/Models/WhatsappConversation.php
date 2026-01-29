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
 * Class WhatsappConversation
 * 
 * @property string $id
 * @property string $tenant_id
 * @property string|null $customer_id
 * @property string $whatsapp_number
 * @property string $conversation_status
 * @property Carbon|null $last_message_at
 * @property int $unread_count
 * @property Carbon $created_at
 * 
 * @property Customer|null $customer
 * @property Tenant $tenant
 * @property Collection|WhatsappMessage[] $whatsapp_messages
 * @property Collection|WhatsappOrder[] $whatsapp_orders
 *
 * @package App\Models
 */
class WhatsappConversation extends Model
{
	use HasUuids;

	protected $table = 'whatsapp_conversations';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'last_message_at' => 'datetime',
		'unread_count' => 'int'
	];

	protected $fillable = [
		'tenant_id',
		'customer_id',
		'whatsapp_number',
		'conversation_status',
		'last_message_at',
		'unread_count'
	];

	public function customer()
	{
		return $this->belongsTo(Customer::class);
	}

	public function tenant()
	{
		return $this->belongsTo(Tenant::class);
	}

	public function whatsapp_messages()
	{
		return $this->hasMany(WhatsappMessage::class, 'conversation_id');
	}

	public function whatsapp_orders()
	{
		return $this->hasMany(WhatsappOrder::class, 'conversation_id');
	}
}
