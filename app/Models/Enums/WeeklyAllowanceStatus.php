<?php

namespace App\Models\Enums;

enum WeeklyAllowanceStatus: string
{
    case NotSet = 'NOT_SET';
    case Stable = 'STABLE';
    case Watchful = 'WATCHFUL';
    case Pressured = 'PRESSURED';
    case Critical = 'CRITICAL';
    case OverPlan = 'OVER_PLAN';
}
