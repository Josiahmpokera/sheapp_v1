<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class WhatsappOrder
 * 
 * @property string $id
 * @property string|null $conversation_id
 * @property string|null $sale_id
 * @property string $order_status
 * @property array|null $order_data
 * @property float|null $total_amount
 * @property Carbon $created_at
 * @property Carbon|null $confirmed_at
 * 
 * @property WhatsappConversation|null $whatsapp_conversation
 * @property Sale|null $sale
 *
 * @package App\Models
 */
class WhatsappOrder extends Model
{
	use HasUuids;

	protected $table = 'whatsapp_orders';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'order_data' => 'json',
		'total_amount' => 'float',
		'confirmed_at' => 'datetime'
	];

	protected $fillable = [
		'conversation_id',
		'sale_id',
		'order_status',
		'order_data',
		'total_amount',
		'confirmed_at'
	];

	public function whatsapp_conversation()
	{
		return $this->belongsTo(WhatsappConversation::class, 'conversation_id');
	}

	public function sale()
	{
		return $this->belongsTo(Sale::class);
	}
}
