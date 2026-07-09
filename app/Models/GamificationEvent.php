<?php

namespace App\Models;

use App\Models\Enums\RecoveryXpEventType;
use Illuminate\Database\Eloquent\Model;

class GamificationEvent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'event_type' => RecoveryXpEventType::class,
            'occurred_on' => 'immutable_date',
        ];
    }
}
