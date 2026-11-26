<?php

namespace App\Models;

class Channel extends SheetModel
{
    public const CODES = ['MC1', 'MC2', 'MC3', 'MC4'];

    protected $casts = ['synced_at' => 'datetime'];
}
