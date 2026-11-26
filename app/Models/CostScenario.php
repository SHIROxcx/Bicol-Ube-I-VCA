<?php

namespace App\Models;

use App\Services\CostingService;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostScenario extends SheetModel
{
    protected $casts = [
        'setts' => 'float', 'stakes' => 'float', 'inputs' => 'float', 'labor' => 'float', 'postharvest' => 'float',
        'gross_yield_kg' => 'float', 'loss_pct' => 'float', 'farmgate_price' => 'float', 'cons_added' => 'float',
        'cons_price' => 'float', 'proc_added' => 'float', 'proc_price' => 'float', 'stress' => 'boolean', 'synced_at' => 'datetime',
    ];

    /** The twelve costing inputs as numbers, keyed like CostingService::DEFAULTS. */
    public function inputValues(): array
    {
        $keys = array_keys(CostingService::DEFAULTS);

        return array_combine($keys, array_map(fn (string $key) => (float) $this->getAttribute($key), $keys));
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }
}
