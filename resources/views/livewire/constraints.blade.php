<div>
    <x-card title="Constraints & Opportunities (C&O) Linking & Ranking Matrix" subtitle="Official scores come from the sheet. Scoring sessions are kept in the app and never change the sheet.">
        <div class="flex flex-col lg:flex-row lg:items-end gap-3 mb-4">
            <div>
                <label for="session" class="label">Scores shown</label>
                <select id="session" wire:model.live="sessionId" class="field lg:w-72">
                    <option value="">Official (sheet)</option>
                    @foreach ($sessions as $option)<option value="{{ $option->id }}">{{ $option->name }} — {{ $option->office->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="sort" class="label">Order</label>
                <select id="sort" wire:model.live="sort" class="field lg:w-44">
                    <option value="sheet">Sheet order</option>
                    <option value="rank">Highest rank first</option>
                </select>
            </div>
            @can('constraints.score')
                <form wire:submit="createSession" class="lg:ml-auto flex items-end gap-2">
                    <div>
                        <label for="session-name" class="label">New scoring session</label>
                        <input id="session-name" wire:model="sessionName" maxlength="100" placeholder="e.g. April validation" class="field">
                    </div>
                    <x-button>Open session</x-button>
                </form>
            @endcan
        </div>
        @error('sessionName')<p class="mb-2 text-xs text-rose-700">{{ $message }}</p>@enderror
        @error('score')<p class="mb-2 text-xs text-rose-700" role="alert">{{ $message }}</p>@enderror
        @if ($session)
            <p class="mb-3 rounded-xl bg-blue-50 border border-blue-200 px-3 py-2 text-xs text-blue-800">
                Session “{{ $session->name }}” of {{ $session->office->name }}. Rows marked “sheet” have no score in this session yet and use the official values.
            </p>
        @endif

        <div class="overflow-x-auto">
            <table class="vca-table">
                <thead>
                <tr>
                    <th scope="col" class="text-center">Rank</th><th scope="col">Code & segment</th><th scope="col">Constraint & linked opportunity</th>
                    @foreach (\App\Models\VcaConstraint::CRITERIA as $criterion)<th scope="col" class="text-center">{{ ucfirst($criterion) }} (1–5)</th>@endforeach
                    <th scope="col" class="text-center">Total / 20</th><th scope="col">Tier & lead</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    @php($c = $row['item']['constraint'])
                    <tr wire:key="c-{{ $c->id }}-{{ $sessionId }}" data-code="{{ $c->code }}">
                        <td class="text-center"><span class="inline-flex items-center justify-center w-7 h-7 rounded-full font-extrabold {{ $row['rank'] <= 3 ? 'bg-ube-700 text-white' : 'bg-slate-100' }}">#{{ $row['rank'] }}</span></td>
                        <td><span class="font-mono font-bold text-ube-700">{{ $c->code }}</span><p class="text-[10px] text-slate-500">{{ $c->segment }}</p></td>
                        <td class="max-w-xs">
                            <p class="font-bold text-slate-900">{{ $c->statement }}</p>
                            <p class="text-[11px] text-emerald-700 mt-0.5">→ {{ $c->opportunity }}</p>
                            @if ($session && ! $row['item']['scored'])<span class="text-[10px] font-semibold text-slate-400">sheet</span>@endif
                        </td>
                        @foreach (\App\Models\VcaConstraint::CRITERIA as $criterion)
                            <td class="text-center font-mono font-bold">
                                @if ($editable)
                                    <select aria-label="{{ $c->code }} {{ $criterion }}" wire:change="score({{ $c->id }}, '{{ $criterion }}', $event.target.value)" class="rounded-lg border-slate-300 py-1 text-xs">
                                        @foreach (range(1, 5) as $n)<option value="{{ $n }}" @selected($row['item'][$criterion] === $n)>{{ $n }}</option>@endforeach
                                    </select>
                                @else
                                    {{ $row['item'][$criterion] }}
                                @endif
                            </td>
                        @endforeach
                        <td class="text-center font-mono font-extrabold text-sm text-ube-800">{{ $row['total'] }}</td>
                        <td><x-badge :value="$c->tier" /><p class="text-[10px] text-slate-500 mt-1">{{ $c->lead_office }}</p></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-8 text-center text-slate-400">No constraints in the sheet yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>
