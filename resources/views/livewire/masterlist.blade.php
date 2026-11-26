<div>
    <x-card>
        <div class="flex flex-col gap-3 mb-4">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Record type">
                @foreach (['' => 'All Entries', 'Buyer' => 'Buyers', 'Producer' => 'Producers', 'Earlier Lead' => 'Earlier Leads'] as $value => $label)
                    <button type="button" wire:click="$set('type', '{{ $value }}')" aria-pressed="{{ $type === $value ? 'true' : 'false' }}"
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold {{ $type === $value ? 'bg-ube-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="flex flex-col md:flex-row gap-2">
                <label class="sr-only" for="province">Province</label>
                <select id="province" wire:model.live="province" class="field md:w-52">
                    <option value="">All provinces / locations</option>
                    @foreach (\App\Models\Actor::PROVINCES as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach
                </select>
                <label class="sr-only" for="stage">Evidence stage</label>
                <select id="stage" wire:model.live="stage" class="field md:w-48">
                    <option value="">All evidence stages</option>
                    @foreach (\App\Models\Actor::STAGES as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach
                </select>
                <label class="sr-only" for="search">Search</label>
                <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, organization, place, variety, ID…" class="field flex-1">
                @can('data.export')
                    <x-button variant="secondary" :href="$exportUrl">Export CSV</x-button>
                @endcan
            </div>
        </div>

        <div class="overflow-x-auto" wire:loading.class="opacity-60">
            <table class="vca-table">
                <thead>
                <tr>
                    <th scope="col">ID</th><th scope="col">Type</th><th scope="col">Organization & contact</th><th scope="col">Province / location</th>
                    <th scope="col">Variety / specs</th><th scope="col">Volume / area</th><th scope="col">Evidence stage</th><th scope="col">Notes</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($actors as $actor)
                    <tr wire:key="actor-{{ $actor->id }}">
                        <td class="font-mono font-bold text-ube-700"><a href="{{ route('actors.show', $actor) }}" class="hover:underline">{{ $actor->record_id }}</a></td>
                        <td><span class="px-2 py-0.5 rounded-md bg-slate-100 font-semibold whitespace-nowrap">{{ $actor->type }}</span></td>
                        <td><p class="font-bold text-slate-900">{{ $actor->organization }}</p><p class="text-slate-500">{{ $actor->contact_person }}</p></td>
                        <td><p class="font-semibold">{{ $actor->province }}</p><p class="text-slate-500">{{ $actor->location() }}</p></td>
                        <td>{{ $actor->variety }}</td>
                        <td class="font-mono">{{ $actor->volume_text }}</td>
                        <td>
                            <x-badge :value="$actor->evidence_stage" />
                            @if ($actor->activeVerification)<span class="block mt-1 text-[10px] font-bold text-emerald-700">✓ KII verified</span>@endif
                        </td>
                        <td class="text-slate-500 max-w-xs">{{ $actor->note }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-8 text-center text-slate-400">No matching records found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-[11px] text-slate-500 mt-3">{{ $actors->total() }} of {{ $total }} records</p>
        <div class="mt-2">{{ $actors->links() }}</div>
    </x-card>
</div>
