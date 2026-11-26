<?php

namespace App\Http\Controllers;

use App\Jobs\SyncSheetJob;
use App\Models\SyncRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    /** "Sync now" runs in the request, so the result shows at once without a queue worker. */
    public function __invoke(Request $request): RedirectResponse
    {
        $previous = (int) SyncRun::max('id');
        SyncSheetJob::dispatchSync('manual', $request->user()->id);
        $run = SyncRun::where('id', '>', $previous)->where('triggered_by', $request->user()->id)->latest('id')->first();

        if (! $run) {
            return back()->with('error', 'A sync is already running. Try again in a moment.');
        }

        $summary = "Sync {$run->status}: {$run->rows_read} rows read, {$run->rows_changed} changed, {$run->rows_failed} failed, {$run->rows_deleted} removed.";

        return back()->with($run->status === 'success' ? 'status' : 'error', $summary);
    }
}
