<?php

namespace App\Models;

use App\Models\Enums\GoalContributionSourceType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class GoalContribution extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'source_type' => GoalContributionSourceType::class,
            'contribution_date' => 'immutable_date',
        ];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function extraIncome(): BelongsTo
    {
        return $this->belongsTo(ExtraIncome::class, 'linked_extra_income_id');
    }
}
