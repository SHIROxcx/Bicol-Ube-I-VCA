<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A record filled from a sheet tab. Only importers (and validated app input) write to these. */
abstract class SheetModel extends Model
{
    use SoftDeletes;

    protected $guarded = [];
}
