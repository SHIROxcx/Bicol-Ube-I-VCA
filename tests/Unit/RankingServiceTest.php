<?php

use App\Services\RankingService;

function scores(string $code, int $m, int $i, int $r, int $f): array
{
    return ['code' => $code, 'market' => $m, 'income' => $i, 'resilience' => $r, 'feasibility' => $f];
}

it('gives tied totals the same rank and skips the ranks they used', function () {
    $ranked = (new RankingService)->rank([
        scores('C1', 5, 5, 4, 4), scores('C2', 5, 4, 3, 5), scores('C3', 4, 5, 5, 4),
        scores('C4', 5, 4, 3, 4), scores('C5', 5, 5, 3, 5), scores('C6', 4, 5, 3, 4),
        scores('C7', 4, 4, 3, 4), scores('C8', 4, 4, 3, 3), scores('C9', 4, 3, 3, 3),
        scores('C10', 4, 3, 4, 5), scores('C11', 4, 3, 3, 4), scores('C12', 4, 4, 4, 5),
    ]);

    expect($ranked->mapWithKeys(fn ($row) => [$row['item']['code'] => $row['rank']])->all())->toBe([
        'C1' => 1, 'C2' => 4, 'C3' => 1, 'C4' => 6, 'C5' => 1, 'C6' => 6,
        'C7' => 9, 'C8' => 10, 'C9' => 12, 'C10' => 6, 'C11' => 10, 'C12' => 4,
    ])->and($ranked->first()['total'])->toBe(18);
});

it('returns nothing for an empty list', function () {
    expect((new RankingService)->rank([]))->toBeEmpty();
});
