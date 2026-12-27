<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OfflineSyncLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'has_negative_stock' => 'boolean',
        'negative_stock_details' => 'array',
        'offline_created_at' => 'datetime',
        'synced_at' => 'datetime',
    ];
}
