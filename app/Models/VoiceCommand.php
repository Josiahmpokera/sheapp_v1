<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class VoiceCommand
 * 
 * @property string $id
 * @property int $user_id
 * @property string|null $store_id
 * @property string $command_text
 * @property string|null $original_language
 * @property string|null $command_type
 * @property string|null $intent_detected
 * @property array|null $entities_extracted
 * @property bool|null $was_successful
 * @property array|null $result_data
 * @property int|null $processing_time_ms
 * @property Carbon $created_at
 * 
 * @property Store|null $store
 * @property User $user
 *
 * @package App\Models
 */
class VoiceCommand extends Model
{
	use HasUuids;

	protected $table = 'voice_commands';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'user_id' => 'int',
		'entities_extracted' => 'json',
		'was_successful' => 'bool',
		'result_data' => 'json',
		'processing_time_ms' => 'int'
	];

	protected $fillable = [
		'user_id',
		'store_id',
		'command_text',
		'original_language',
		'command_type',
		'intent_detected',
		'entities_extracted',
		'was_successful',
		'result_data',
		'processing_time_ms'
	];

	public function store()
	{
		return $this->belongsTo(Store::class);
	}

	public function user()
	{
		return $this->belongsTo(User::class);
	}
}
