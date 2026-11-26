<?php

namespace App\Services;

use App\Models\VcaConstraint;
use Illuminate\Support\Collection;

class RankingService
{
    /**
     * Totals the four criteria and ranks them. Tied totals share a rank (1, 1, 1, 4).
     * Keeps the input order; each row is ['item' => ..., 'total' => int, 'rank' => int].
     */
    public function rank(iterable $items): Collection
    {
        $rows = collect($items)->values()->map(fn ($item) => [
            'item' => $item,
            'total' => array_sum(array_map(fn (string $criterion) => (int) data_get($item, $criterion), VcaConstraint::CRITERIA)),
        ]);

        return $rows->map(fn (array $row) => [...$row, 'rank' => $rows->where('total', '>', $row['total'])->count() + 1]);
    }
}
