<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MapLayerFeature extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['properties' => 'array'];
}
