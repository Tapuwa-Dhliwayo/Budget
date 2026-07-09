<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    protected $table = 'user_profile';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'app_lock_enabled' => 'boolean',
            'biometric_unlock_enabled' => 'boolean',
            'created_date' => 'immutable_date',
        ];
    }
}
