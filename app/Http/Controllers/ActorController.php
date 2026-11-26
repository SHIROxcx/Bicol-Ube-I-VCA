<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\CropWindow;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActorController extends Controller
{
    private const EXPORT_COLUMNS = [
        'record_id', 'type', 'organization', 'contact_person', 'province', 'municipality', 'barangay', 'latitude', 'longitude',
        'variety', 'volume_text', 'area_ha', 'est_volume_mt', 'evidence_stage', 'note', 'source',
    ];

    /** Priority actors plus field-verified and sample-tested records. */
    public function index(): View
    {
        return view('profiles', [
            'actors' => Actor::with('activeVerification.office')
                ->where(fn ($q) => $q->where('is_priority', true)->orWhereIn('evidence_stage', ['Field Verified', 'Sample Tested']))
                ->orderByDesc('is_priority')->orderBy('record_id')->get(),
        ]);
    }

    public function show(Actor $actor): View
    {
        return view('actor', [
            'actor' => $actor->load('activeVerification.office'),
            'crops' => CropWindow::where('record_id', $actor->record_id)->orderBy('harvest_start')->get(),
        ]);
    }

    public function verify(Request $request, Actor $actor): RedirectResponse
    {
        $data = $request->validate(['remarks' => ['nullable', 'string', 'max:500']]);

        if ($actor->activeVerification) {
            return back()->with('status', "{$actor->record_id} is already KII verified.");
        }

        $actor->verifications()->create([
            'user_id' => $request->user()->id, 'office_id' => $request->user()->office_id,
            'remarks' => $data['remarks'] ?? null, 'verified_at' => now(),
        ]);
        Audit::log('kii', "Marked {$actor->record_id} ({$actor->organization}) KII verified", $actor);

        return back()->with('status', "{$actor->record_id} marked KII verified.");
    }

    public function revoke(Request $request, Actor $actor): RedirectResponse
    {
        $revoked = $actor->verifications()->whereNull('revoked_at')->update(['revoked_at' => now(), 'revoked_by' => $request->user()->id]);

        if ($revoked) {
            Audit::log('kii', "Removed the KII verification of {$actor->record_id}", $actor);
        }

        return back()->with('status', "KII verification removed from {$actor->record_id}.");
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate(array_fill_keys(['type', 'province', 'evidence_stage', 'search'], ['nullable', 'string', 'max:100']));
        $actors = Actor::filtered($filters)->orderBy('record_id')->get();

        Audit::log('export', 'Exported the masterlist as CSV', null, ['rows' => $actors->count(), 'filters' => array_filter($filters)]);

        return response()->streamDownload(function () use ($actors) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel read ₱ and ñ
            fputcsv($out, self::EXPORT_COLUMNS, escape: '');
            foreach ($actors as $actor) {
                fputcsv($out, array_map(function (string $column) use ($actor) {
                    $value = $actor->getAttribute($column);

                    // A text cell starting with these would run as a formula in a spreadsheet.
                    return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
                }, self::EXPORT_COLUMNS), escape: '');
            }
            fclose($out);
        }, 'masterlist-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
