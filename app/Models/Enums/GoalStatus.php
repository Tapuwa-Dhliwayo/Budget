<?php

namespace App\Models\Enums;

enum GoalStatus: string
{
    case Active = 'ACTIVE';
    case Paused = 'PAUSED';
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';
    case Deferred = 'DEFERRED';
}
