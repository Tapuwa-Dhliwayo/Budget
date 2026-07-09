<?php

namespace App\Models;

use App\Models\Enums\GoalHealthClassification;
use App\Models\Enums\GoalPriority;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\GoalType;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Goal extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'goal_type' => GoalType::class,
            'priority' => GoalPriority::class,
            'health_classification' => GoalHealthClassification::class,
            'status' => GoalStatus::class,
            'target_date' => 'immutable_date',
            'completed_at' => 'immutable_date',
        ];
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(GoalContribution::class);
    }

    public function extraIncomes(): HasMany
    {
        return $this->hasMany(ExtraIncome::class, 'linked_goal_id');
    }
}
