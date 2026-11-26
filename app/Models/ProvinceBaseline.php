<?php

namespace App\Models;

class ProvinceBaseline extends SheetModel
{
    protected $casts = [
        'rsbsa_ha' => 'float', 'psa_area_ha' => 'float', 'psa_volume_mt' => 'float', 'synced_at' => 'datetime',
    ];
}
