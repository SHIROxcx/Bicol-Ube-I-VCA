<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CropWindow extends SheetModel
{
    protected $casts = [
        'planting_start' => 'date', 'planting_end' => 'date', 'harvest_start' => 'date',
        'harvest_end' => 'date', 'est_volume_mt' => 'float', 'synced_at' => 'datetime',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Actor::class, 'record_id', 'record_id');
    }
}
