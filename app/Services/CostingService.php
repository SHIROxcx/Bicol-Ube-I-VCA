<?php

namespace App\Services;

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
}
