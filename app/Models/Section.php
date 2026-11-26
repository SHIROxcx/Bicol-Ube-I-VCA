<?php

namespace App\Models;

class Section extends SheetModel
{
    public const STATUSES = ['Pending Fieldwork', 'In Progress', 'Draft Ready', 'Validated'];

    protected $casts = ['percent' => 'integer', 'synced_at' => 'datetime'];
}
