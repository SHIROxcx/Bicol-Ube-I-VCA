<x-layouts.app>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-card title="TWG Activities & VCA Milestones" class="self-start">
            <ul class="space-y-2.5">
                @forelse ($events as $event)
                    @php($dates = $event->date_raw ?: $event->start_date->format('M j, Y').($event->end_date->ne($event->start_date) ? ' – '.$event->end_date->format('M j, Y') : ''))
                    <li class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-extrabold text-ube-800 bg-ube-50 border border-ube-200 px-2 py-0.5 rounded-md">{{ $dates }}</span>
                            <a href="{{ \App\Support\GoogleCalendar::link($event->title, trim($event->lead_office.' · '.$event->details, ' ·'), $event->start_date, $event->end_date) }}"
                               target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold text-blue-700 hover:underline">+ Add to Google Calendar ↗<span class="sr-only">: {{ $event->title }}</span></a>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900">{{ $event->title }}</h3>
                        <p class="text-[11px] text-slate-600">{{ $event->lead_office }} @if ($event->details) • {{ $event->details }} @endif</p>
                        @if ($event->status)<x-badge :value="$event->status" />@endif
                    </li>
                @empty
                    <li class="text-sm text-slate-400">No activities in the sheet yet.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card title="Bicol Ube Planting & Harvest Calendar" subtitle="Standing crops and projected harvests by cluster" class="self-start">
            <ul class="space-y-2.5">
                @forelse ($crops as $crop)
                    <li class="p-3.5 rounded-xl border border-emerald-200/70 bg-emerald-50/30 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded-md">Harvest: {{ $crop->harvest_raw ?: $crop->harvest_start?->format('M j, Y') ?: 'to be confirmed' }}</span>
                            @if ($crop->harvest_start)
                                <a href="{{ \App\Support\GoogleCalendar::link('Ube harvest: '.$crop->cluster, trim('Variety: '.$crop->variety.' | Volume: '.$crop->est_volume_raw), $crop->harvest_start, $crop->harvest_end ?? $crop->harvest_start) }}"
                                   target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold text-blue-700 hover:underline">+ Add to Google Calendar ↗<span class="sr-only">: {{ $crop->cluster }}</span></a>
                            @endif
                        </div>
                        <h3 class="text-xs font-bold text-slate-900">
                            @if ($crop->actor)<a href="{{ route('actors.show', $crop->actor) }}" class="hover:underline">{{ $crop->cluster }}</a>@else{{ $crop->cluster }}@endif
                        </h3>
                        <p class="flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-slate-600">
                            <span>Variety: <strong>{{ $crop->variety ?: '—' }}</strong></span>
                            <span>Planting: <strong>{{ $crop->planting_raw ?: $crop->planting_start?->format('M Y') ?: '—' }}</strong></span>
                            <span>Estimate: <strong class="text-ube-700">{{ $crop->est_volume_raw ?: '—' }}</strong></span>
                            @if ($crop->status)<x-badge :value="$crop->status" />@endif
                        </p>
                    </li>
                @empty
                    <li class="text-sm text-slate-400">No crop windows in the sheet yet.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</x-layouts.app>
