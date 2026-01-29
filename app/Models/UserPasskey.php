<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class UserPasskey
 * 
 * @property string $id
 * @property int $user_id
 * @property string $credential_id
 * @property string $public_key
 * @property int $sign_count
 * @property string|null $transports
 * @property string|null $device_name
 * @property Carbon $created_at
 * 
 * @property User $user
 *
 * @package App\Models
 */
class UserPasskey extends Model
{
	use HasUuids;

	protected $table = 'user_passkeys';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'user_id' => 'int',
		'sign_count' => 'int'
	];

	protected $fillable = [
		'user_id',
		'credential_id',
		'public_key',
		'sign_count',
		'transports',
		'device_name'
	];

	public function user()
	{
		return $this->belongsTo(User::class);
	}
}
