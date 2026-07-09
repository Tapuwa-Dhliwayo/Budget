<?php

namespace App\Models;

use App\Models\Enums\ExtraIncomeAllocationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtraIncomeAllocation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'allocation_type' => ExtraIncomeAllocationType::class,
        ];
    }

    public function extraIncome(): BelongsTo
    {
        return $this->belongsTo(ExtraIncome::class);
    }

    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class, 'linked_debt_id');
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class, 'linked_goal_id');
    }

    public function debtPayment(): BelongsTo
    {
        return $this->belongsTo(DebtPayment::class);
    }

    public function goalContribution(): BelongsTo
    {
        return $this->belongsTo(GoalContribution::class);
    }
}
