<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GamificationProfile extends Model
{
    public $incrementing = false;

    protected $keyType = 'int';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'last_logged_date' => 'immutable_date',
            'badge_ids' => 'array',
        ];
    }

}
