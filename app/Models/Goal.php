<?php

namespace App\Models;

class Goal extends SheetModel
{
    protected $casts = ['target_year' => 'integer', 'synced_at' => 'datetime'];
}
