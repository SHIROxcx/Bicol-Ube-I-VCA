<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\Channel;
use App\Models\CropWindow;
use App\Models\Goal;
use App\Models\ProductForm;
use App\Models\Section;
use App\Models\Setting;
use App\Models\SourceReference;
use App\Models\TwgEvent;
use App\Models\VcaConstraint;
use App\Services\CostingService;
use App\Services\ProvinceService;
use App\Services\RankingService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The single-page replica of the prototype. Its script expects the prototype's field names. */
class DashboardController extends Controller
{
    /** History entries that were written into the prototype. */
    private const PROTOTYPE_LOG = [
        ['time' => 'Nov 25, 2026', 'office' => 'I-PLAN', 'msg' => 'Updated timeline to May 2027 release per Ms. Cuya\'s revised Inception Note.'],
        ['time' => 'Nov 25, 2026', 'office' => 'AMAD / I-PLAN', 'msg' => 'Reconciled 25 Nov 4 producer profiles & updated B001 to 4C Agri Farm Products and Supply.'],
        ['time' => 'Nov 23, 2026', 'office' => 'ORED / HVCDP', 'msg' => 'Issued Memorandum convening Nov 26 Bicol Ube VCA Inception Meeting.'],
    ];

    public function __invoke(Request $request): View
    {
        return view('dashboard', ['data' => $this->data($request)]);
    }

    public function export(Request $request): StreamedResponse
    {
        $office = $request->user()->office->name;
        $data = collect($this->data($request))->except(['office', 'activityLog', 'justSignedIn', 'urls', 'can', 'priorityIds']);
        Audit::log('export', 'Exported the dashboard snapshot as JSON', null, ['rows' => count($data['masterRecords'])]);

        return response()->streamDownload(
            fn () => print json_encode(['exportedAt' => now()->toIso8601String(), 'exportedBy' => $office, ...$data], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'Bicol_Ube_IVCA_Database_Snapshot.json',
            ['Content-Type' => 'application/json'],
        );
    }

    public function __construct(private ProvinceService $provinces, private RankingService $ranking) {}

    /** One criterion of one constraint, saved in the signed-in office's "Main screen" scoring session. */
    public function score(Request $request): JsonResponse
    {
        $input = $request->validate([
            'constraint' => ['required', 'string', 'max:20'],
            'criterion' => ['required', Rule::in(VcaConstraint::CRITERIA)],
            'score' => ['required', 'integer', 'between:1,5'],
        ]);
        $constraint = VcaConstraint::where('code', $input['constraint'])->firstOrFail();

        $this->ranking->saveScore($this->ranking->mainScreenSession($request->user()), $constraint, $input['criterion'], (int) $input['score'], $request->user());

        return response()->json(['saved' => true]);
    }

    /** The costing inputs on screen, saved as the office's scenario. The main screen has no name field, so it gets a dated one. */
    public function scenario(Request $request, CostingService $costing): JsonResponse
    {
        $request->merge(['name' => $request->input('name') ?: 'Main screen — '.now()->format('M j, Y g:i A')]);
        $input = $request->validate(CostingService::scenarioRules(), [], CostingService::scenarioAttributes());

        $scenario = $costing->saveScenario($input['inputs'], $request->boolean('stress'), $input['name'], $request->user());

        return response()->json(['name' => $scenario->name]);
    }

    /** What the Overview tab shows besides the totals its script counts: all of it comes from the sheet tabs and the masterlist. */
    private function overview(Collection $actors): array
    {
        $coverage = $this->provinces->coverage();
        $baselines = $coverage->pluck('baseline')->filter();
        $sum = fn (string $column) => round((float) $baselines->sum($column), 2);
        // The first priority buyer in the sheet is the lead buyer reference.
        $lead = $actors->first(fn (Actor $a) => $a->type === 'Buyer' && $a->is_priority);

        return [
            'provinces' => $coverage->map(fn (array $p) => [
                'name' => $p['name'], 'rsbsa_ha' => $p['baseline']?->rsbsa_ha, 'psa_volume_mt' => $p['baseline']?->psa_volume_mt,
                'profiles' => $p['profiles'], 'status' => $p['status'],
            ])->all(),
            'baseline' => [
                'year' => $baselines->max('psa_year'), 'rsbsa_as_of' => $baselines->first()?->rsbsa_as_of,
                'psa_volume_mt' => $sum('psa_volume_mt'), 'psa_area_ha' => $sum('psa_area_ha'), 'rsbsa_ha' => $sum('rsbsa_ha'),
                'rsbsa_farmers' => (int) $baselines->sum('rsbsa_farmers'),
            ],
            'channels' => Channel::orderBy('channel')->get()->map(fn (Channel $c) => [
                'code' => $c->channel, 'name' => $c->name, 'route' => $c->route_description, 'status' => $c->status,
            ])->all(),
            'leadBuyer' => $lead ? [
                'id' => $lead->record_id, 'org' => $lead->organization, 'short' => rtrim(Str::words($lead->organization, 3, ''), ',.'),
                'volume' => $lead->volume_text, 'variety' => $lead->variety,
                // There is no price column: take a quoted "₱65–70/kg" from the note, or show a dash rather than guess.
                'price' => preg_match('/₱\s?\d[\d,.]*(?:\s?[–-]\s?\d[\d,.]*)?\s?\/\s?kg/u', (string) $lead->note, $m) ? $m[0] : '—',
            ] : null,
        ];
    }

    private function data(Request $request): array
    {
        $office = $request->user()->office;
        $mine = $this->ranking->mainScreenScores($request->user());
        $rows = fn (string $model) => $model::orderBy('source_row')->get();
        $forms = $rows(ProductForm::class);
        $titles = $forms->pluck('title', 'form_id');
        $actors = $rows(Actor::class);
        $day = fn ($date) => $date?->format('Ymd') ?? '';
        $dayAfter = fn ($date) => $date?->copy()->addDay()->format('Ymd') ?? '';

        $data = [
            'office' => ['id' => $office->code, 'name' => $office->name, 'user' => $request->user()->username, 'role' => $office->role_label, 'lead' => $office->lead],
            'justSignedIn' => (bool) $request->session()->get('signed_in'),
            // Full addresses from the server, so the script works when the app sits in a sub-folder (WAMP: /Bicol Ube I-VCA/public).
            'urls' => ['score' => route('dashboard.score'), 'scenario' => route('dashboard.scenario'), 'actor' => route('actors.show', 'RECORD')],
            // For display only: the routes check the same permissions.
            'can' => ['score' => $request->user()->can('constraints.score'), 'scenario' => $request->user()->can('scenarios.save')],
            'vcaSections' => $rows(Section::class)->map(fn (Section $s) => [
                'id' => $s->section_id, 'num' => $s->number, 'title' => $s->title, 'lead' => $s->lead_office,
                'status' => $s->status, 'pct' => $s->percent, 'docUrl' => $s->google_doc_url, 'note' => $s->note,
            ]),
            'productFormNodes' => $forms->map(fn (ProductForm $f) => [
                'id' => $f->form_id, 'tier' => $f->tier, 'icon' => $f->icon, 'title' => $f->title,
                'parent' => collect($f->parent_form_ids)->map(fn ($id) => $titles[$id] ?? $id)->join(', ') ?: 'Harvested & Graded Tubers',
                'connector' => $f->connector_label, 'desc' => $f->description,
            ]),
            // The office's own saved scores replace the sheet's; the sheet is never changed.
            'constraintsList' => $rows(VcaConstraint::class)->map(fn (VcaConstraint $c) => [
                'id' => $c->code, 'segment' => $c->segment, 'constraint' => $c->statement, 'opportunity' => $c->opportunity,
                ...($mine->get($c->id) ?? $c)->only(VcaConstraint::CRITERIA), 'tier' => $c->tier, 'lead' => $c->lead_office,
            ]),
            'visionStatement' => Setting::get('vision_statement', ''),
            'targetYear' => Setting::get('target_year', ''),
            'baselineYear' => Setting::get('baseline_year', ''),
            'strategicGoals' => $rows(Goal::class)->map(fn (Goal $g) => [
                'id' => $g->goal_id, 'pillar' => $g->pillar, 'indicator' => $g->indicator, 'base' => $g->baseline,
                'target' => $g->target, 'unit' => $g->unit, 'lead' => $g->lead_office,
            ]),
            'masterRecords' => $actors->map(fn (Actor $a) => array_map(fn ($value) => $value ?? '', [
                'id' => $a->record_id, 'type' => $a->type, 'org' => $a->organization, 'contact' => $a->contact_person,
                'province' => $a->province, 'location' => $a->location(), 'variety' => $a->variety,
                'vol' => $a->volume_text, 'stage' => $a->evidence_stage, 'note' => $a->note,
            ])),
            'priorityIds' => $actors->where('is_priority', true)->pluck('record_id')->values(),
            'overview' => $this->overview($actors),
            'referenceLibrary' => $rows(SourceReference::class)->map(fn (SourceReference $r) => [
                'id' => $r->ref_id, 'cat' => $r->category, 'title' => $r->title, 'url' => $r->url, 'desc' => $r->description,
            ]),
            'twgCalendarEvents' => TwgEvent::orderBy('start_date')->orderBy('source_row')->get()->map(fn (TwgEvent $e) => [
                'date' => $e->date_raw ?: $e->start_date->format('M j, Y').($e->end_date->ne($e->start_date) ? ' – '.$e->end_date->format('M j, Y') : ''),
                'iso' => $day($e->start_date), 'isoEnd' => $dayAfter($e->end_date), 'title' => $e->title,
                'lead' => implode(' • ', array_filter([$e->lead_office, $e->details])), 'status' => $e->status,
            ]),
            'cropCalendarEvents' => $rows(CropWindow::class)->map(fn (CropWindow $c) => [
                'cluster' => $c->cluster, 'variety' => $c->variety, 'planting' => $c->planting_raw, 'harvest' => $c->harvest_raw,
                'vol' => $c->est_volume_raw, 'status' => $c->status,
                'iso' => $day($c->harvest_start), 'isoEnd' => $dayAfter($c->harvest_end ?? $c->harvest_start),
            ]),
            // Sign-ins stay out of this list; only shared work is shown.
            'activityLog' => Activity::with('causer.office')->whereIn('event', ['kii', 'scenario', 'scoring', 'map_layer'])
                ->latest('id')->limit(5)->get()->map(fn (Activity $a) => [
                    'time' => $a->created_at->format('M j, Y'), 'office' => strtoupper($a->causer?->office?->code ?? 'system'), 'msg' => $a->description,
                ])->concat(self::PROTOTYPE_LOG),
        ];

        // Plain arrays throughout, so the same data serves the page and the download.
        return json_decode(json_encode($data), true);
    }
}
