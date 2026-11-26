<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\Channel;
use App\Models\ProvinceBaseline;
use App\Models\Section;
use App\Models\SyncRun;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class OverviewController extends Controller
{
    /** Events every office may see. Sign-ins and account changes stay in the admin audit log. */
    private const PUBLIC_EVENTS = ['sync', 'kii', 'scenario', 'scoring', 'map_layer'];

    public function __invoke(): View
    {
        $count = fn (string $column) => Actor::selectRaw("{$column}, count(*) as total")->groupBy($column)->pluck('total', $column);
        $byType = $count('type');
        $byStage = $count('evidence_stage');

        $profiles = Actor::where('type', 'Producer')->selectRaw('province, evidence_stage, count(*) as total')
            ->groupBy('province', 'evidence_stage')->get()->groupBy('province');
        $baselines = ProvinceBaseline::orderBy('source_row')->get()->keyBy('province');

        $provinces = $baselines->keys()->merge(Actor::BICOL_PROVINCES)->unique()->map(function (string $name) use ($baselines, $profiles) {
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
        });

        return view('overview', [
            'total' => $byType->sum(),
            'types' => collect(Actor::TYPES)->mapWithKeys(fn ($type) => [$type => (int) $byType->get($type, 0)]),
            'stages' => collect(Actor::STAGES)->mapWithKeys(fn ($stage) => [$stage => (int) $byStage->get($stage, 0)]),
            'verified' => Actor::whereHas('activeVerification')->count(),
            'progress' => (int) round((float) Section::avg('percent')),
            'sectionCount' => Section::count(),
            'provinces' => $provinces,
            'channels' => Channel::orderBy('channel')->get(),
            'activity' => Activity::with('causer.office')->whereIn('event', self::PUBLIC_EVENTS)->latest('id')->limit(8)->get(),
            'lastRun' => SyncRun::latest('id')->first(),
        ]);
    }
}
