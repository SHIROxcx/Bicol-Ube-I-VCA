<x-layouts.app>
    @push('assets') @vite('resources/js/overview.js') @endpush

    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-card>
                <p class="text-xs font-semibold text-slate-500 uppercase">Masterlist Entries</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ number_format($total) }}</p>
                <p class="text-xs text-slate-500 mt-1">{{ $types->map(fn ($count, $type) => "{$count} {$type}")->join(' • ') }}</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold text-slate-500 uppercase">I-VCA Draft Progress</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $progress }}%</p>
                <p class="text-xs text-slate-500 mt-1">Average of {{ $sectionCount }} sections</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold text-slate-500 uppercase">KII Verified</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $verified }}</p>
                <p class="text-xs text-slate-500 mt-1">Records confirmed in the app</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold text-slate-500 uppercase">Last Sheet Sync</p>
                @if ($lastRun)
                    <p class="text-xl font-extrabold text-slate-900 mt-2">{{ $lastRun->started_at->format('M j, g:i A') }}</p>
                    <p class="text-xs text-slate-500 mt-1"><x-badge :value="$lastRun->status" /> {{ $lastRun->rows_read }} rows, {{ $lastRun->rows_failed }} failed</p>
                @else
                    <p class="text-xl font-extrabold text-slate-900 mt-2">Never</p>
                    <p class="text-xs text-slate-500 mt-1">Use “Sync now” to load the sheet.</p>
                @endif
            </x-card>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <x-card class="xl:col-span-7" title="Six-Province Baseline & Field Validation Status" subtitle="Area and volume from the baseline tab; profiles counted from the masterlist">
                <div class="overflow-x-auto">
                    <table class="vca-table">
                        <thead>
                        <tr>
                            <th scope="col">Province</th>
                            <th scope="col" class="text-right">RSBSA (ha)</th>
                            <th scope="col" class="text-right">PSA (MT)</th>
                            <th scope="col" class="text-right">Producer profiles</th>
                            <th scope="col">Field status</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($provinces as $province)
                            <tr @class(['bg-amber-50/60' => $province['profiles'] === 0])>
                                <th scope="row" class="py-3 px-3 text-left font-semibold">{{ $province['name'] }}</th>
                                <td class="text-right font-mono">{{ $province['baseline']?->rsbsa_ha !== null ? number_format($province['baseline']->rsbsa_ha, 2) : '—' }}</td>
                                <td class="text-right font-mono">{{ $province['baseline']?->psa_volume_mt !== null ? number_format($province['baseline']->psa_volume_mt, 2) : '—' }}</td>
                                <td @class(['text-right font-semibold', 'text-rose-600' => $province['profiles'] === 0, 'text-ube-700' => $province['profiles'] > 0])>{{ $province['profiles'] }}</td>
                                <td>{{ $province['status'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <div class="xl:col-span-5 space-y-6">
                <x-card title="Evidence Stages">
                    <div class="h-48">
                        <canvas data-chart="{{ $stages->toJson() }}" role="img" aria-label="Records by evidence stage: {{ $stages->map(fn ($c, $s) => "$s $c")->join(', ') }}"></canvas>
                    </div>
                    <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-slate-600">
                        @foreach ($stages as $stage => $count)
                            <li class="flex justify-between"><span>{{ $stage }}</span><strong>{{ $count }}</strong></li>
                        @endforeach
                    </ul>
                </x-card>

                <x-card title="Marketing Channels (MC1–MC4)">
                    <ul class="space-y-2.5 text-xs">
                        @forelse ($channels as $channel)
                            <li class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex justify-between items-center gap-3">
                                <div><p class="font-bold text-slate-800">{{ $channel->channel }}: {{ $channel->name }}</p><p class="text-slate-500">{{ $channel->route_description }}</p></div>
                                @if ($channel->status)<x-badge :value="$channel->status" class="shrink-0" />@endif
                            </li>
                        @empty
                            <li class="text-slate-400">No channels in the sheet yet.</li>
                        @endforelse
                    </ul>
                </x-card>
            </div>
        </div>

        <x-card title="Recent TWG Activity">
            <ul class="space-y-2 text-xs text-slate-600">
                @forelse ($activity as $entry)
                    <li class="flex items-start gap-2.5 pb-2 border-b border-slate-100 last:border-0">
                        <span class="px-1.5 py-0.5 rounded bg-ube-100 text-ube-800 font-bold text-[10px] uppercase shrink-0">{{ $entry->causer?->office?->code ?? 'system' }}</span>
                        <div><p class="text-slate-700">{{ $entry->description }}</p><p class="text-[10px] text-slate-400">{{ $entry->created_at->diffForHumans() }}</p></div>
                    </li>
                @empty
                    <li class="text-slate-400">No activity yet.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</x-layouts.app>
