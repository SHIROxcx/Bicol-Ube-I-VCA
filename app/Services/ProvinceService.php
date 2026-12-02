<?php

namespace App\Services;

use App\Models\Actor;
use App\Models\ProvinceBaseline;
use Illuminate\Support\Collection;

/** The six-province table: baseline figures from the sheet next to producer profiles from the masterlist. */
class ProvinceService
{
    /** @return Collection<int, array{name: string, baseline: ?ProvinceBaseline, profiles: int, status: string}> */
    public function coverage(): Collection
    {
        $profiles = Actor::where('type', 'Producer')->selectRaw('province, evidence_stage, count(*) as total')
            ->groupBy('province', 'evidence_stage')->get()->groupBy('province');
        $baselines = ProvinceBaseline::orderBy('source_row')->get()->keyBy('province');

        return $baselines->keys()->merge(Actor::BICOL_PROVINCES)->unique()->map(function (string $name) use ($baselines, $profiles) {
            $stages = $profiles->get($name, collect())->pluck('total', 'evidence_stage');

            return [
                'name' => $name,
                'baseline' => $baselines->get($name),
                'profiles' => (int) $stages->sum(),
                // The sheet's own wording wins; otherwise derive it from the evidence stages.
                'status' => $baselines->get($name)?->field_status ?: match (true) {
                    $stages->has('Sample Tested') => 'Sample Tested',
                    $stages->has('Field Verified') => 'Field Verified',
                    $stages->isNotEmpty() => 'Profiled',
                    default => 'No profiles yet',
                },
            ];
        })->values();
    }
}
