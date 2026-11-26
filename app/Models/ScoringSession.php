<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScoringSession extends Model
{
    protected $guarded = [];

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(ConstraintScore::class);
    }
}
