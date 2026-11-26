<?php

use App\Services\CostingService;

function cost(array $override = [], bool $stress = false): array
{
    return (new CostingService)->calculate([...CostingService::DEFAULTS, ...$override], $stress);
}

it('reproduces the prototype defaults', function () {
    $r = cost();

    expect($r['saleable_kg'])->toBe(8000)
        ->and($r['break_even'])->toBe(27.5)
        ->and($r['net_income'])->toBe(300000.0)
        ->and(number_format($r['return_above_cost'], 1))->toBe('136.4')
        ->and(array_column($r['rows'], 'profit'))->toBe([37.5, 18.0, 42.0])
        ->and(array_column($r['rows'], 'profit_share'))->toBe(['38.5', '18.5', '43.1'])
        ->and(array_column($r['rows'], 'margin_share'))->toBe(['35.1', '16.2', '48.6'])
        ->and($r['total'])->toBe(['added' => 87.5, 'sell' => 185.0, 'profit' => 97.5]);
});

it('applies the -20% price and yield stress test', function () {
    $r = cost(stress: true);

    expect($r['saleable_kg'])->toBe(6400)
        ->and(number_format($r['break_even'], 2))->toBe('34.38')
        ->and(round($r['net_income'], 2))->toBe(112800.0)
        ->and(number_format($r['return_above_cost'], 1))->toBe('51.3');
});

it('keeps the prototype fallbacks for blank yield and total loss', function () {
    expect(cost(['gross_yield_kg' => null, 'loss_pct' => 0])['saleable_kg'])->toBe(1)
        ->and(cost(['gross_yield_kg' => 0, 'loss_pct' => 80])['saleable_kg'])->toBe(1)
        ->and(cost(['setts' => 0, 'stakes' => 0, 'inputs' => 0, 'labor' => 0, 'postharvest' => 0])['return_above_cost'])->toBe(0.0);
});

it('rounds saleable output half up, like JavaScript', function () {
    expect(cost(['gross_yield_kg' => 5, 'loss_pct' => 50])['saleable_kg'])->toBe(3);
});

it('shows zero profit shares when the chain makes no profit', function () {
    $r = cost(['farmgate_price' => 1, 'cons_price' => 1, 'proc_price' => 1]);

    expect(array_column($r['rows'], 'profit_share'))->toBe(['0.0', '0.0', '0.0']);
});
