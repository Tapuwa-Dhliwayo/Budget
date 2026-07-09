<?php

namespace App\Models;

use App\Models\Enums\DebtPaymentType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class DebtPayment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payment_type' => DebtPaymentType::class,
            'paid_on' => 'immutable_date',
        ];
    }

    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class);
    }
}
