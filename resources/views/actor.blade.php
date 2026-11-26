<x-layouts.app>
    <p class="mb-4 text-xs"><a href="{{ route('masterlist') }}" class="font-semibold text-ube-700 hover:underline">← Masterlist</a></p>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <x-actor-card :actor="$actor" :linked="false" />
        <x-card title="Record details">
            <dl class="grid grid-cols-2 gap-3 text-xs">
                @foreach ([
                    'Area (ha)' => $actor->area_ha ?? $actor->area_ha_raw,
                    'Estimated volume (MT)' => $actor->est_volume_mt ?? $actor->est_volume_mt_raw,
                    'Coordinates' => $actor->latitude !== null ? "{$actor->latitude}, {$actor->longitude}" : 'Missing',
                    'Source' => $actor->source,
                    'Sheet row' => $actor->source_row,
                    'Synced' => $actor->synced_at?->format('M j, Y g:i A'),
                ] as $label => $value)
                    <div><dt class="font-semibold text-slate-500">{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
                @endforeach
            </dl>
            @if ($crops->isNotEmpty())
                <h3 class="mt-5 mb-2 text-xs font-bold uppercase text-slate-500">Crop calendar</h3>
                <ul class="space-y-1 text-xs">
                    @foreach ($crops as $crop)
                        <li>{{ $crop->cluster }}: planting {{ $crop->planting_raw ?: '—' }}, harvest {{ $crop->harvest_raw ?: '—' }}</li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</x-layouts.app>
