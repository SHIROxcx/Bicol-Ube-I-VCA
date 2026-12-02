<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\Channel;
use App\Models\Section;
use App\Models\SyncRun;
use App\Services\ProvinceService;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class OverviewController extends Controller
{
    /** Events every office may see. Sign-ins and account changes stay in the admin audit log. */
    private const PUBLIC_EVENTS = ['sync', 'kii', 'scenario', 'scoring', 'map_layer'];

    public function __invoke(ProvinceService $provinces): View
    {
        $count = fn (string $column) => Actor::selectRaw("{$column}, count(*) as total")->groupBy($column)->pluck('total', $column);
        $byType = $count('type');
        $byStage = $count('evidence_stage');

        return view('overview', [
            'total' => $byType->sum(),
            'types' => collect(Actor::TYPES)->mapWithKeys(fn ($type) => [$type => (int) $byType->get($type, 0)]),
            'stages' => collect(Actor::STAGES)->mapWithKeys(fn ($stage) => [$stage => (int) $byStage->get($stage, 0)]),
            'verified' => Actor::whereHas('activeVerification')->count(),
            'progress' => (int) round((float) Section::avg('percent')),
            'sectionCount' => Section::count(),
            'provinces' => $provinces->coverage(),
            'channels' => Channel::orderBy('channel')->get(),
            'activity' => Activity::with('causer.office')->whereIn('event', self::PUBLIC_EVENTS)->latest('id')->limit(8)->get(),
            'lastRun' => SyncRun::latest('id')->first(),
        ]);
    }
}
