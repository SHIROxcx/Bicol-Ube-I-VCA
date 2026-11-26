<?php

namespace App\Models;

class Flow extends SheetModel
{
    protected $casts = [
        'origin_lat' => 'float', 'origin_lng' => 'float', 'destination_lat' => 'float',
        'destination_lng' => 'float', 'volume_mt_per_month' => 'float', 'synced_at' => 'datetime',
    ];
}
