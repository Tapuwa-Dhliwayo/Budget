<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NetWorthSnapshot extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'snapshot_date' => 'immutable_date',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(NetWorthSnapshotItem::class);
    }
}
