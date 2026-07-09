<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NetWorthSnapshotItem extends Model
{
    protected $guarded = [];

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(NetWorthSnapshot::class, 'net_worth_snapshot_id');
    }
}
