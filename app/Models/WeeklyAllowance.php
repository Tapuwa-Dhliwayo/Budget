<?php

namespace App\Models;

use App\Models\Enums\WeekType;
use Illuminate\Database\Eloquent\Model;

class WeeklyAllowance extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'week_start_date' => 'immutable_date',
            'week_end_date' => 'immutable_date',
            'week_type' => WeekType::class,
        ];
    }
}
