<x-layouts.app>
    <div class="space-y-6">
        <x-card :title="$selected ? 'Row problems in the run of '.$selected->started_at->format('M j, Y g:i A') : 'Row problems'"
                subtitle="Errors were not imported (the last good version stays). Warnings were imported with the field left blank.">
            @if ($selected?->message)<p class="mb-3 text-xs font-semibold text-rose-700">{{ $selected->message }}</p>@endif
            <div class="overflow-x-auto">
                <table class="vca-table">
                    <thead><tr><th scope="col">Severity</th><th scope="col">Tab</th><th scope="col">Sheet row</th><th scope="col">Column</th><th scope="col">Value</th><th scope="col">Problem</th></tr></thead>
                    <tbody>
                    @forelse ($errors_ as $error)
                        <tr>
                            <td><x-badge :value="$error->severity" /></td>
                            <td class="font-semibold">{{ $error->tab }}</td>
                            <td class="font-mono">{{ $error->sheet_row ?? '—' }}</td>
                            <td class="font-mono">{{ $error->column_name ?? '—' }}</td>
                            <td class="max-w-xs break-words">{{ $error->value }}</td>
                            <td>{{ $error->message }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">{{ $selected ? 'No problems in this run.' : 'No sync has run yet.' }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Sync runs" subtitle="Kept for 30 days">
            <div class="overflow-x-auto">
                <table class="vca-table">
                    <thead><tr><th scope="col">Started</th><th scope="col">Status</th><th scope="col">Triggered by</th><th scope="col">Read</th><th scope="col">Applied</th><th scope="col">Changed</th><th scope="col">Failed</th><th scope="col">Removed</th></tr></thead>
                    <tbody>
                    @foreach ($runs as $run)
                        <tr @class(['bg-ube-50' => $selected?->is($run)])>
                            <td><a href="{{ route('admin.sync', ['run' => $run->id, 'page' => $runs->currentPage()]) }}" class="font-semibold text-ube-700 hover:underline">{{ $run->started_at->format('M j, g:i:s A') }}</a></td>
                            <td><x-badge :value="$run->status" /></td>
                            <td>{{ $run->triggered_via }}{{ $run->user ? ' · '.$run->user->office->name : '' }}</td>
                            <td>{{ $run->rows_read }}</td><td>{{ $run->rows_upserted }}</td><td>{{ $run->rows_changed }}</td><td>{{ $run->rows_failed }}</td><td>{{ $run->rows_deleted }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $runs->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
