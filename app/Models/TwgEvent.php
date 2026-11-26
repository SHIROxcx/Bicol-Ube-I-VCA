<?php

namespace App\Models;

class TwgEvent extends SheetModel
{
    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'synced_at' => 'datetime'];
}
