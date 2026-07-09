<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklyRecoveryAction extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'week_start_date' => 'immutable_date',
            'week_end_date' => 'immutable_date',
            'is_completed' => 'bool',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
