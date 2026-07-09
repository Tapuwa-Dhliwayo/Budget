<?php

namespace App\Models;

use App\Models\Enums\ExtraIncomeAllocationType;
use App\Models\Enums\ExtraIncomeType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class ExtraIncome extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'income_type' => ExtraIncomeType::class,
            'allocation_type' => ExtraIncomeAllocationType::class,
            'date_received' => 'immutable_date',
        ];
    }

    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class, 'linked_debt_id');
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class, 'linked_goal_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ExtraIncomeAllocation::class);
    }
}
