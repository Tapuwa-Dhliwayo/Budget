<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BudgetCycle extends Model
{
    protected $primaryKey = 'month_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
        ];
    }
}
