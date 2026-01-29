<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class UserPermission
 * 
 * @property string $id
 * @property int $user_id
 * @property string $permission_key
 * @property Carbon $granted_at
 * @property int|null $granted_by
 * 
 * @property User $user
 *
 * @package App\Models
 */
class UserPermission extends Model
{
	use HasUuids;

	protected $table = 'user_permissions';
	public $incrementing = false;
	protected $keyType = 'string';
	public $timestamps = false;

	protected $casts = [
		'user_id' => 'int',
		'granted_at' => 'datetime',
		'granted_by' => 'int'
	];

	protected $fillable = [
		'user_id',
		'permission_key',
		'granted_at',
		'granted_by'
	];

	public function user()
	{
		return $this->belongsTo(User::class);
	}
}
