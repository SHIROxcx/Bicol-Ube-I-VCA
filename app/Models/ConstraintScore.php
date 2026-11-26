<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConstraintScore extends Model
{
    protected $guarded = [];

    protected $casts = ['market' => 'integer', 'income' => 'integer', 'resilience' => 'integer', 'feasibility' => 'integer'];
}
