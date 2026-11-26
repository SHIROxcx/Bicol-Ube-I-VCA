<?php

namespace App\Http\Controllers;

use App\Models\CropWindow;
use App\Models\Goal;
use App\Models\ProductForm;
use App\Models\Section;
use App\Models\Setting;
use App\Models\SourceReference;
use App\Models\TwgEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The read-only pages: what the sheet holds, in sheet order. */
class PageController extends Controller
{
    public function sections(): View
    {
        return view('sections', ['sections' => Section::orderBy('source_row')->get()]);
    }

    public function productForms(Request $request): View
    {
        $forms = ProductForm::orderBy('source_row')->get();
        $selected = $forms->firstWhere('form_id', $request->query('node')) ?? $forms->first();

        return view('product-forms', [
            'tiers' => ProductForm::TIERS,
            'forms' => $forms->groupBy('tier'),
            'titles' => $forms->pluck('title', 'form_id'),
            'selected' => $selected,
            'children' => $selected ? $forms->filter(fn (ProductForm $f) => in_array($selected->form_id, $f->parent_form_ids ?? [], true)) : collect(),
        ]);
    }

    public function vision(): View
    {
        $statement = Setting::get('vision_statement');
        $targetYear = Setting::get('target_year');
        $baselineYear = Setting::get('baseline_year');
        $goals = Goal::orderBy('source_row')->get();

        $summary = collect([
            'BICOL UBE INDUSTRY COMPETITIVENESS VISION'.($targetYear ? " ({$targetYear})" : ''),
            $statement,
            '',
            'STRATEGIC GOALS & INDICATORS ('.trim("{$baselineYear} BASELINE").' -> '.trim("{$targetYear} TARGET").'):',
            ...$goals->map(fn (Goal $g) => "- [{$g->pillar}] {$g->indicator}: {$g->baseline} -> {$g->target} ({$g->unit}) | Lead: {$g->lead_office}"),
        ])->join("\n");

        return view('vision', compact('statement', 'targetYear', 'baselineYear', 'goals', 'summary'));
    }

    public function references(): View
    {
        return view('references', ['references' => SourceReference::orderBy('source_row')->get()]);
    }

    public function calendar(): View
    {
        return view('calendar', [
            'events' => TwgEvent::orderBy('start_date')->orderBy('source_row')->get(),
            // Entries without a readable harvest date go last.
            'crops' => CropWindow::with('actor')->orderByRaw('harvest_start is null')->orderBy('harvest_start')->get(),
        ]);
    }
}
