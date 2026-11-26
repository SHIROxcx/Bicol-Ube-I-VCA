@php
    $peso = fn (float $v, int $d = 2) => '₱'.number_format($v, $d);
    $labels = \App\Services\CostingService::LABELS;
    $groups = [array_slice($labels, 0, 8, true), array_slice($labels, 8, null, true)];
    $colours = ['bg-emerald-600', 'bg-blue-600', 'bg-ube-600'];
@endphp
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <div class="xl:col-span-5 space-y-5">
        <x-card title="Farm & Channel Cost Input (1 Hectare)" subtitle="Per-cycle ube budget (10-month crop)">
            <x-slot:actions><button type="button" wire:click="resetDefaults" class="text-xs font-semibold text-ube-700 hover:underline">Reset baseline</button></x-slot:actions>
            @foreach ($groups as $g => $fields)
                @if ($g === 1)<p class="pt-3 mt-3 border-t border-slate-100 mb-2 text-xs font-bold text-ube-800 uppercase tracking-wider">Downstream RFP comparison (per kg fresh-tuber equivalent)</p>@endif
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($fields as $key => $label)
                        <div>
                            <label for="in-{{ $key }}" class="label">{{ $label }}</label>
                            <input id="in-{{ $key }}" type="number" step="any" min="0" @if ($key === 'loss_pct') max="80" @endif wire:model.live.debounce.250ms="inputs.{{ $key }}" class="field font-mono">
                            @error("inputs.$key")<p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            @endforeach
            <label class="mt-4 inline-flex items-center gap-2 text-xs font-semibold text-rose-700">
                <input type="checkbox" wire:model.live="stress" class="rounded border-rose-300 text-rose-600">
                Apply −20% price & yield stress test
            </label>
        </x-card>

        <x-card title="Saved scenarios">
            @can('scenarios.save')
                <form wire:submit="save" class="flex gap-2 mb-3">
                    <label for="scenario-name" class="sr-only">Scenario name</label>
                    <input id="scenario-name" wire:model="name" maxlength="100" placeholder="Scenario name" class="field flex-1">
                    <x-button>Save current</x-button>
                </form>
                @error('name')<p class="mb-2 text-[11px] text-rose-700">{{ $message }}</p>@enderror
                @if (session('scenario'))<p class="mb-2 text-xs font-semibold text-emerald-700" role="status">{{ session('scenario') }}</p>@endif
            @endcan
            <ul class="divide-y divide-slate-100 text-xs">
                @forelse ($scenarios as $scenario)
                    <li class="flex items-center justify-between gap-2 py-2" wire:key="scenario-{{ $scenario->id }}">
                        <span><strong>{{ $scenario->name }}</strong> <span class="text-slate-500">{{ $scenario->origin === 'sheet' ? 'from sheet' : $scenario->office?->name }}{{ $scenario->stress ? ' · stressed' : '' }}</span></span>
                        <button type="button" wire:click="load({{ $scenario->id }})" class="font-semibold text-ube-700 hover:underline">Load<span class="sr-only"> {{ $scenario->name }}</span></button>
                    </li>
                @empty
                    <li class="py-2 text-slate-400">No saved scenarios.</li>
                @endforelse
            </ul>
        </x-card>
    </div>

    <div class="xl:col-span-7 space-y-5" aria-live="polite">
        <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-2 2xl:grid-cols-4 gap-3">
            @foreach ([
                ['Saleable Output', number_format($result['saleable_kg']).' kg', true],
                ['Break-Even Price', $peso($result['break_even']).'/kg', true],
                ['Farm Net Income', $peso(round($result['net_income']), 0), $result['net_income'] >= 0],
                ['Return Above Cost', number_format($result['return_above_cost'], 1).'%', $result['return_above_cost'] >= 0],
            ] as [$label, $value, $good])
                <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                    <p class="text-[11px] font-semibold text-slate-500 uppercase">{{ $label }}</p>
                    <p class="text-xl font-extrabold mt-1 {{ $good ? 'text-slate-900' : 'text-rose-600' }}">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <x-card title="Relative Financial Position (RFP): Fresh-Tuber Equivalent" subtitle="Illustrative prospective model (replace with KII transaction actuals)">
            <div class="overflow-x-auto">
                <table class="vca-table">
                    <thead><tr><th scope="col">VC Actor</th><th scope="col" class="text-right">Added cost</th><th scope="col" class="text-right">Selling price</th><th scope="col" class="text-right">Unit profit</th><th scope="col" class="text-right">% Profit</th><th scope="col" class="text-right">% Margin</th></tr></thead>
                    <tbody class="font-mono">
                    @foreach ($result['rows'] as $row)
                        <tr>
                            <th scope="row" class="py-3 px-3 text-left font-sans font-semibold">{{ $row['name'] }}</th>
                            <td class="text-right">{{ $peso($row['added']) }}</td>
                            <td class="text-right">{{ $peso($row['sell']) }}</td>
                            <td class="text-right font-bold {{ $row['profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $peso($row['profit']) }}</td>
                            <td class="text-right font-bold text-ube-700">{{ $row['profit_share'] }}%</td>
                            <td class="text-right">{{ $row['margin_share'] }}%</td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50 font-bold">
                        <th scope="row" class="py-3 px-3 text-left font-sans">Chain total (reconciled)</th>
                        <td class="text-right">{{ $peso($result['total']['added']) }}</td>
                        <td class="text-right">{{ $peso($result['total']['sell']) }}</td>
                        <td class="text-right">{{ $peso($result['total']['profit']) }}</td>
                        <td class="text-right">100.0%</td>
                        <td class="text-right">100.0%</td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <h3 class="mt-5 mb-2 text-xs font-bold text-slate-700">Chain profit distribution</h3>
            <div class="w-full h-6 rounded-xl overflow-hidden flex text-[11px] font-bold text-white bg-slate-100" role="img"
                 aria-label="Profit share: {{ collect($result['rows'])->map(fn ($r) => $r['name'].' '.$r['profit_share'].'%')->join(', ') }}">
                @foreach ($result['rows'] as $i => $row)
                    @php($width = max(0, (float) $row['profit_share']))
                    <div class="{{ $colours[$i] }} flex items-center justify-center" style="width: {{ $width }}%">{{ $width >= 12 ? $width.'%' : '' }}</div>
                @endforeach
            </div>
            <ul class="flex flex-wrap gap-4 text-[11px] text-slate-600 pt-2">
                @foreach ($result['rows'] as $i => $row)
                    <li class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm {{ $colours[$i] }}"></span>{{ $row['name'] }}</li>
                @endforeach
            </ul>
        </x-card>
    </div>
</div>
