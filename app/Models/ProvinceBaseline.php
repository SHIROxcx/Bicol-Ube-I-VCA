<?php

namespace App\Models;

class ProvinceBaseline extends SheetModel
{
    protected $casts = [
        'rsbsa_ha' => 'float', 'rsbsa_farmers' => 'integer', 'psa_area_ha' => 'float', 'psa_volume_mt' => 'float',
        'psa_year' => 'integer', 'synced_at' => 'datetime',
    ];
}
