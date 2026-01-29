<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class WhatsappMessage
 * 
 * @property string $id
 * @property string $conversation_id
 * @property string|null $message_type
 * @property string|null $direction
 * @property string|null $message_content
 * @property string|null $media_url
 * @property string|null $whatsapp_message_id
 * @property string|null $status
 * @property Carbon $created_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $read_at
 * 
 * @property WhatsappConversation $whatsapp_conversation
 *
 * @package App\Models
 */
class WhatsappMessage extends Model
{
	use HasUuids;

	protected $table = 'whatsapp_messages';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'delivered_at' => 'datetime',
		'read_at' => 'datetime'
	];

	protected $fillable = [
		'conversation_id',
		'message_type',
		'direction',
		'message_content',
		'media_url',
		'whatsapp_message_id',
		'status',
		'delivered_at',
		'read_at'
	];

	public function whatsapp_conversation()
	{
		return $this->belongsTo(WhatsappConversation::class, 'conversation_id');
	}
}
