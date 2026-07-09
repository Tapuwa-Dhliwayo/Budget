<?php

namespace App\Models\Enums;

enum GoalFeasibilityStatus: string
{
    case Feasible = 'FEASIBLE';
    case Tight = 'TIGHT';
    case Risky = 'RISKY';
    case NotFeasible = 'NOT_FEASIBLE';
}
