<?php

namespace App\Models\Enums;

enum GoalHealthClassification: string
{
    case Healthy = 'HEALTHY';
    case Neutral = 'NEUTRAL';
    case Risky = 'RISKY';
}
