<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MapLayer extends Model
{
    use SoftDeletes;

    public const HAZARD_TYPES = ['flood' => 'Flood', 'typhoon' => 'Typhoon', 'volcano' => 'Volcano', 'drought' => 'Drought', 'other' => 'Other'];

    protected $guarded = [];

    public function features(): HasMany
    {
        return $this->hasMany(MapLayerFeature::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
