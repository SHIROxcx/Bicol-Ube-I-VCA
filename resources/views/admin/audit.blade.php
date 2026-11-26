<x-layouts.app>
    <x-card title="Audit log" subtitle="Sign-ins, syncs, and every change made in the app">
        <form method="GET" class="flex items-end gap-2 mb-4">
            <div>
                <label for="event" class="label">Event</label>
                <select id="event" name="event" class="field w-48">
                    <option value="">All events</option>
                    @foreach ($events as $option)<option value="{{ $option }}" @selected($event === $option)>{{ $option }}</option>@endforeach
                </select>
            </div>
            <x-button variant="secondary">Filter</x-button>
        </form>
        <div class="overflow-x-auto">
            <table class="vca-table">
                <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">Event</th><th scope="col">What happened</th><th scope="col">IP address</th></tr></thead>
                <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td class="whitespace-nowrap">{{ $entry->created_at->format('M j, Y g:i:s A') }}</td>
                        <td>{{ $entry->causer ? $entry->causer->username.' · '.$entry->causer->office->name : 'System / signed out' }}</td>
                        <td class="font-mono">{{ $entry->event }}</td>
                        <td>{{ $entry->description }}
                            @php($details = collect($entry->properties)->except('ip'))
                            @if ($details->isNotEmpty())<p class="text-[10px] text-slate-500 break-all">{{ $details->toJson() }}</p>@endif
                        </td>
                        <td class="font-mono">{{ $entry->properties['ip'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-slate-400">Nothing logged yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $entries->links() }}</div>
    </x-card>
</x-layouts.app>
