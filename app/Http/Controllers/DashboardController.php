<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\CropWindow;
use App\Models\Goal;
use App\Models\ProductForm;
use App\Models\Section;
use App\Models\Setting;
use App\Models\SourceReference;
use App\Models\TwgEvent;
use App\Models\VcaConstraint;
use App\Support\Audit;
use Illuminate\Http\Request;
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
        $data = collect($this->data($request))->except(['office', 'activityLog', 'justSignedIn', 'priorityIds']);
        Audit::log('export', 'Exported the dashboard snapshot as JSON', null, ['rows' => count($data['masterRecords'])]);

        return response()->streamDownload(
            fn () => print json_encode(['exportedAt' => now()->toIso8601String(), 'exportedBy' => $office, ...$data], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'Bicol_Ube_IVCA_Database_Snapshot.json',
            ['Content-Type' => 'application/json'],
        );
    }

    private function data(Request $request): array
    {
        $office = $request->user()->office;
        $rows = fn (string $model) => $model::orderBy('source_row')->get();
        $forms = $rows(ProductForm::class);
        $titles = $forms->pluck('title', 'form_id');
        $actors = $rows(Actor::class);
        $day = fn ($date) => $date?->format('Ymd') ?? '';
        $dayAfter = fn ($date) => $date?->copy()->addDay()->format('Ymd') ?? '';

        $data = [
            'office' => ['id' => $office->code, 'name' => $office->name, 'user' => $request->user()->username, 'role' => $office->role_label, 'lead' => $office->lead],
            'justSignedIn' => (bool) $request->session()->get('signed_in'),
            'vcaSections' => $rows(Section::class)->map(fn (Section $s) => [
                'id' => $s->section_id, 'num' => $s->number, 'title' => $s->title, 'lead' => $s->lead_office,
                'status' => $s->status, 'pct' => $s->percent, 'docUrl' => $s->google_doc_url, 'note' => $s->note,
            ]),
            'productFormNodes' => $forms->map(fn (ProductForm $f) => [
                'id' => $f->form_id, 'tier' => $f->tier, 'icon' => $f->icon, 'title' => $f->title,
                'parent' => collect($f->parent_form_ids)->map(fn ($id) => $titles[$id] ?? $id)->join(', ') ?: 'Harvested & Graded Tubers',
                'connector' => $f->connector_label, 'desc' => $f->description,
            ]),
            'constraintsList' => $rows(VcaConstraint::class)->map(fn (VcaConstraint $c) => [
                'id' => $c->code, 'segment' => $c->segment, 'constraint' => $c->statement, 'opportunity' => $c->opportunity,
                ...$c->only(VcaConstraint::CRITERIA), 'tier' => $c->tier, 'lead' => $c->lead_office,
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
