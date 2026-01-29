<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class VoiceShortcut
 * 
 * @property string $id
 * @property int $user_id
 * @property string $shortcut_phrase
 * @property string $command_template
 * @property string|null $language
 * @property int $use_count
 * @property Carbon $created_at
 * 
 * @property User $user
 *
 * @package App\Models
 */
class VoiceShortcut extends Model
{
	use HasUuids;

	protected $table = 'voice_shortcuts';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'user_id' => 'int',
		'use_count' => 'int'
	];

	protected $fillable = [
		'user_id',
		'shortcut_phrase',
		'command_template',
		'language',
		'use_count'
	];

	public function user()
	{
		return $this->belongsTo(User::class);
	}
}
