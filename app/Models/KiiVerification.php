<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KiiVerification extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['verified_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }
}
