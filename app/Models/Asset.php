<?php

namespace App\Models;

use App\Models\Enums\AssetType;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'asset_type' => AssetType::class,
            'is_active' => 'bool',
        ];
    }
}
