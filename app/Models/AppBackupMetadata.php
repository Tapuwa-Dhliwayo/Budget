<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppBackupMetadata extends Model
{
    protected $table = 'app_backup_metadata';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'last_backup_date' => 'immutable_date',
            'verified_at' => 'immutable_datetime',
        ];
    }
}
