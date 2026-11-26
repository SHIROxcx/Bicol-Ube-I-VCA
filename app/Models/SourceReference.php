<?php

namespace App\Models;

class SourceReference extends SheetModel
{
    protected $casts = ['synced_at' => 'datetime'];
}
