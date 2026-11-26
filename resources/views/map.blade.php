<x-layouts.app>
    @push('assets') @vite('resources/js/map.js') @endpush

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-9 space-y-4">
            <x-card class="!p-3">
                <fieldset class="flex flex-wrap gap-x-5 gap-y-2 mb-3 text-xs font-semibold">
                    <legend class="sr-only">Map layers</legend>
                    @foreach ([
                        'actors' => ['Actors', route('map.actors'), true],
                        'clusters' => ['Production clusters', route('map.clusters'), false],
                        'flows' => ['Commodity flows (MC1–MC4)', route('map.flows'), true],
                        'boundaries' => ['Boundaries', route('map.boundaries'), true],
                    ] as $kind => [$label, $url, $on])
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" data-layer="{{ $kind }}" data-url="{{ $url }}" @checked($on) class="rounded text-ube-700"> {{ $label }}</label>
                    @endforeach
                    @foreach ($layers as $layer)
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" data-layer="hazard" data-url="{{ route('map.hazard', $layer) }}" data-hazard="{{ $layer->hazard_type }}" class="rounded text-ube-700"> {{ $layer->name }}</label>
                    @endforeach
                </fieldset>
                <p data-map-status class="text-xs text-rose-700" role="status"></p>
                <div id="map" class="h-[65vh] w-full rounded-xl border border-slate-200 z-0"></div>
                <div class="mt-3 flex flex-wrap gap-4 text-[11px] text-slate-600">
                    <span><i class="inline-block w-2.5 h-2.5 rounded-full bg-blue-600"></i> Buyer</span>
                    <span><i class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-600"></i> Producer</span>
                    <span><i class="inline-block w-2.5 h-2.5 rounded-full bg-amber-500"></i> Earlier lead</span>
                    <span><i class="inline-block w-4 h-1 bg-sky-600"></i> MC1</span>
                    <span><i class="inline-block w-4 h-1 bg-amber-600"></i> MC2</span>
                    <span><i class="inline-block w-4 h-1 bg-ube-600"></i> MC3</span>
                    <span><i class="inline-block w-4 h-1 bg-rose-600"></i> MC4</span>
                    <span class="text-slate-400">Cluster circles grow with area, or estimated volume when no area is given. Flow lines grow with monthly volume.</span>
                </div>
                @unless ($hasBoundaries)
                    <p class="mt-2 text-xs text-amber-800 bg-amber-50 rounded-lg px-3 py-2">No boundaries imported yet. An administrator loads them with <code>php artisan map:import-boundaries</code>.</p>
                @endunless
            </x-card>

            <x-card title="Hazard layers (CRVA)" subtitle="Count the actors inside each layer">
                <ul class="divide-y divide-slate-100 text-xs">
                    @forelse ($layers as $layer)
                        <li class="py-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-bold text-slate-900">{{ $layer->name }} <x-badge :value="$hazardTypes[$layer->hazard_type] ?? $layer->hazard_type" /></p>
                                    <p class="text-slate-500">Source: {{ $layer->source }} · {{ $layer->license_note }} · {{ $layer->features_count }} area(s) · uploaded {{ $layer->created_at->format('M j, Y') }} by {{ $layer->uploader->office->name }}</p>
                                </div>
                                <div class="flex gap-2">
                                    <x-button type="button" variant="secondary" data-inside="{{ route('map.hazard.actors', $layer) }}" data-target="inside-{{ $layer->id }}">Actors inside</x-button>
                                    @can('maps.upload')
                                        <form method="POST" action="{{ route('map.hazard.destroy', $layer) }}" data-confirm="Remove the layer {{ $layer->name }}?">
                                            @csrf @method('DELETE')
                                            <x-button variant="danger">Remove</x-button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                            <div id="inside-{{ $layer->id }}" class="mt-2" aria-live="polite"></div>
                        </li>
                    @empty
                        <li class="py-3 text-slate-400">No hazard layers uploaded yet.</li>
                    @endforelse
                </ul>

                @can('maps.upload')
                    <form method="POST" action="{{ route('map.hazard.store') }}" enctype="multipart/form-data" class="mt-4 pt-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        <div><label for="layer-name" class="label">Layer name</label><input id="layer-name" name="name" value="{{ old('name') }}" required maxlength="150" class="field"></div>
                        <div><label for="hazard-type" class="label">Hazard type</label>
                            <select id="hazard-type" name="hazard_type" class="field">@foreach ($hazardTypes as $value => $label)<option value="{{ $value }}" @selected(old('hazard_type') === $value)>{{ $label }}</option>@endforeach</select></div>
                        <div><label for="source" class="label">Source</label><input id="source" name="source" value="{{ old('source') }}" required maxlength="255" class="field"></div>
                        <div><label for="license" class="label">License note</label><input id="license" name="license_note" value="{{ old('license_note') }}" required maxlength="255" class="field"></div>
                        <div class="sm:col-span-2"><label for="file" class="label">GeoJSON polygons, WGS84 (server limit {{ ini_get('upload_max_filesize') }})</label><input id="file" name="file" type="file" accept=".geojson,.json" required class="text-xs"></div>
                        <div class="sm:col-span-2"><x-button>Upload layer</x-button></div>
                    </form>
                @endcan
            </x-card>
        </div>

        <x-card title="Missing location" :subtitle="$missingActors->count().' records have no coordinates'" class="xl:col-span-3 self-start">
            <ul class="space-y-1.5 text-xs max-h-[60vh] overflow-y-auto">
                @forelse ($missingActors as $actor)
                    <li><a href="{{ route('actors.show', $actor) }}" class="font-mono font-bold text-ube-700 hover:underline">{{ $actor->record_id }}</a> {{ $actor->organization }} <span class="text-slate-500">{{ $actor->municipality }}</span></li>
                @empty
                    <li class="text-slate-400">Every record has coordinates.</li>
                @endforelse
            </ul>
            @if ($missingClusters)
                <h3 class="mt-4 mb-1 text-xs font-bold text-slate-700">Clusters that cannot be placed</h3>
                <p class="text-xs text-slate-600">{{ implode('; ', $missingClusters) }}</p>
            @endif
            @if ($missingFlows)
                <h3 class="mt-4 mb-1 text-xs font-bold text-slate-700">Flows that cannot be drawn</h3>
                <ul class="text-xs text-slate-600">@foreach ($missingFlows as $missing)<li>{{ $missing['flow_id'] }}: {{ $missing['end'] }} not located</li>@endforeach</ul>
            @endif
        </x-card>
    </div>
</x-layouts.app>
