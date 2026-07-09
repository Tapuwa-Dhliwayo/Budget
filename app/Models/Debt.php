<?php

namespace App\Models;

use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Debt extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'debt_type' => DebtType::class,
            'strategy' => DebtStrategy::class,
            'created_date' => 'immutable_date',
            'closed_date' => 'immutable_date',
            'is_under_debt_review' => 'bool',
            'interest_still_applies' => 'bool',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class);
    }

    public function extraIncomes(): HasMany
    {
        return $this->hasMany(ExtraIncome::class, 'linked_debt_id');
    }
}
