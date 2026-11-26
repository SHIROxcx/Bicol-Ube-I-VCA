<?php

namespace App\Models;

class Goal extends SheetModel
{
    protected $casts = ['baseline_value' => 'float', 'target_value' => 'float', 'target_year' => 'integer', 'synced_at' => 'datetime'];
}
