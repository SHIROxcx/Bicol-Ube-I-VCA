<?php

namespace App\Models;

class ProductForm extends SheetModel
{
    public const TIERS = [
        'fresh' => 'A. Fresh Products',
        'semi' => 'B. Semi-Processed Ingredients',
        'processed' => 'C. Processed Products',
    ];

    protected $casts = ['parent_form_ids' => 'array', 'synced_at' => 'datetime'];
}
