<?php

namespace App\Models\Enums;

enum GoalPriority: string
{
    case Critical = 'CRITICAL';
    case High = 'HIGH';
    case Medium = 'MEDIUM';
    case Low = 'LOW';
}
