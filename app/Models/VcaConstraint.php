<?php

namespace App\Models;

class VcaConstraint extends SheetModel
{
    public const TIERS = ['Immediate', 'Enabling', 'Conditional'];

    public const CRITERIA = ['market', 'income', 'resilience', 'feasibility'];

    protected $table = 'constraints';

    protected $casts = [
        'market' => 'integer', 'income' => 'integer', 'resilience' => 'integer',
        'feasibility' => 'integer', 'synced_at' => 'datetime',
    ];
}
