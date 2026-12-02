<?php

namespace App\Services;

use App\Models\CostScenario;
use App\Models\User;
use App\Support\Audit;

/** Port of calculateCosting() from the prototype dashboard, keeping its fallbacks and rounding. */
class CostingService
{
    public const DEFAULTS = [
        'setts' => 65000, 'stakes' => 35000, 'inputs' => 24000, 'labor' => 78000, 'postharvest' => 18000,
        'gross_yield_kg' => 10000, 'loss_pct' => 20, 'farmgate_price' => 65,
        'cons_added' => 12, 'cons_price' => 95, 'proc_added' => 48, 'proc_price' => 185,
    ];

    public const LABELS = [
        'setts' => 'Planting Materials / Setts (₱)', 'stakes' => 'Staking & Trellis Materials (₱)',
        'inputs' => 'Fertilizers & Inputs (₱)', 'labor' => 'Paid & Family Labor (₱)',
        'postharvest' => 'Postharvest & Hauling (₱)', 'gross_yield_kg' => 'Gross Harvest Yield (kg/ha)',
        'loss_pct' => 'Retained Seed & Losses (%)', 'farmgate_price' => 'Farmgate Price (₱/kg)',
        'cons_added' => 'Consolidator Added Cost (₱/kg)', 'cons_price' => 'Consolidator Selling Price (₱/kg)',
        'proc_added' => 'Processor Added Cost (₱/kg FTE)', 'proc_price' => 'Final Value (₱/kg FTE)',
    ];

    public function calculate(array $input, bool $stress = false): array
    {
        $n = fn (string $key): float => is_numeric($input[$key] ?? null) ? (float) $input[$key] : 0.0;

        $yield = $n('gross_yield_kg') ?: 1.0;
        $price = $n('farmgate_price');
        if ($stress) {
            $yield *= 0.8;
            $price *= 0.8;
        }

        $totalCost = $n('setts') + $n('stakes') + $n('inputs') + $n('labor') + $n('postharvest');
        // floor(x + 0.5) is JavaScript's Math.round
        $saleable = (int) max(1, floor($yield * (1 - $n('loss_pct') / 100) + 0.5));
        $unitCost = $totalCost / $saleable;
        $revenue = $saleable * $price;
        $net = $revenue - $totalCost;

        [$consAdded, $consPrice, $procAdded, $procPrice] = [$n('cons_added'), $n('cons_price'), $n('proc_added'), $n('proc_price')];

        $profits = [$price - $unitCost, $consPrice - ($price + $consAdded), $procPrice - ($consPrice + $procAdded)];
        $margins = [$price, $consPrice - $price, $procPrice - $consPrice];
        $totalProfit = array_sum($profits);
        $share = fn (float $value, float $total): string => $total > 0 ? number_format($value / $total * 100, 1, '.', '') : '0.0';

        $rows = [];
        foreach ([['Farmer (Grower)', $unitCost, $price], ['Consolidator / FCA', $consAdded, $consPrice], ['Processor (FTE)', $procAdded, $procPrice]] as $i => [$name, $added, $sell]) {
            $rows[] = [
                'name' => $name, 'added' => $added, 'sell' => $sell, 'profit' => $profits[$i],
                'profit_share' => $share($profits[$i], $totalProfit),
                'margin_share' => $share($margins[$i], $procPrice ?: 1.0),
            ];
        }

        return [
            'saleable_kg' => $saleable,
            'total_cost' => $totalCost,
            'break_even' => $unitCost,
            'gross_revenue' => $revenue,
            'net_income' => $net,
            'return_above_cost' => $totalCost > 0 ? $net / $totalCost * 100 : 0.0,
            'rows' => $rows,
            'total' => ['added' => $unitCost + $consAdded + $procAdded, 'sell' => $procPrice, 'profit' => $totalProfit],
        ];
    }

    /** Rules for saving a scenario, shared by the costing page and the main screen (`name` and `inputs.*`). */
    public static function scenarioRules(): array
    {
        $keys = array_keys(self::DEFAULTS);

        return [
            'name' => ['required', 'string', 'max:100'],
            ...array_combine(array_map(fn ($k) => "inputs.{$k}", $keys), array_fill(0, count($keys), ['required', 'numeric', 'between:0,999999999'])),
            'inputs.loss_pct' => ['required', 'numeric', 'between:0,80'],
        ];
    }

    public static function scenarioAttributes(): array
    {
        return collect(self::LABELS)->mapWithKeys(fn ($label, $k) => ["inputs.{$k}" => $label])->all();
    }

    /** Stores the inputs as an app scenario for the user's office and logs it. Inputs must already be validated. */
    public function saveScenario(array $inputs, bool $stress, string $name, User $by): CostScenario
    {
        $scenario = CostScenario::create([
            ...array_intersect_key($inputs, self::DEFAULTS),
            'origin' => 'app', 'name' => $name, 'stress' => $stress, 'office_id' => $by->office_id, 'created_by' => $by->id,
        ]);

        $result = $this->calculate($scenario->inputValues(), $stress);
        Audit::log('scenario', sprintf('Saved costing scenario "%s" (break-even ₱%s/kg, net ₱%s)', $name, number_format($result['break_even'], 2), number_format($result['net_income'])), $scenario, causer: $by);

        return $scenario;
    }
}
