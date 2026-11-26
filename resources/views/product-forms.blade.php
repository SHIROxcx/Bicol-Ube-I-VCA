<x-layouts.app>
    <x-card title="Ube Product Forms Mind Map" subtitle="Select a product form to see what it is made from and what it feeds.">
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <div class="xl:col-span-8 rounded-2xl bg-gradient-to-br from-ube-50/70 via-white to-slate-50 border border-ube-200/80 p-4 sm:p-5 space-y-5">
                <div class="flex flex-col items-center">
                    <p class="px-5 py-2.5 rounded-2xl bg-ube-800 text-white shadow-md text-xs font-bold text-center"><span aria-hidden="true">🍠</span> Fresh Harvested Ube Tubers → Sorting, Grading & Cleaning</p>
                    <div class="w-0.5 h-5 bg-ube-500" aria-hidden="true"></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                    @foreach ($tiers as $tier => $label)
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-ube-800 bg-ube-100 border border-ube-200 px-3 py-1.5 rounded-xl text-center">{{ $label }}</h3>
                            @foreach ($forms->get($tier, []) as $form)
                                @php($isSelected = $selected?->is($form))
                                @php($isLinked = $selected && (in_array($form->form_id, $selected->parent_form_ids ?? [], true) || $children->contains($form)))
                                <a href="{{ route('product-forms', ['node' => $form->form_id]) }}" @if ($isSelected) aria-current="true" @endif
                                   class="block p-3 rounded-2xl border shadow-sm transition {{ $isSelected ? 'bg-ube-700 text-white border-ube-800 ring-2 ring-ube-200' : ($isLinked ? 'bg-ube-50 border-ube-500' : 'bg-white border-slate-200 hover:border-ube-500') }}">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-xl leading-none" aria-hidden="true">{{ $form->icon }}</span>
                                        <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded {{ $isSelected ? 'bg-white/20' : 'bg-slate-100 text-slate-500' }}">{{ $form->form_id }}</span>
                                    </div>
                                    <p class="text-xs font-bold leading-snug">{{ $form->title }}</p>
                                    <p class="text-[10px] mt-1 font-semibold {{ $isSelected ? 'text-ube-100' : 'text-ube-700' }}">
                                        ↳ from {{ collect($form->parent_form_ids)->map(fn ($id) => $titles[$id] ?? $id)->join(', ') ?: 'harvested tubers' }}
                                    </p>
                                    @if ($form->connector_label)<p class="text-[10px] {{ $isSelected ? 'text-white/80' : 'text-slate-500' }}">by {{ $form->connector_label }}</p>@endif
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <aside class="xl:col-span-4 rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs space-y-3 self-start" aria-label="Selected product form">
                @if ($selected)
                    <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                        <h3 class="text-sm font-bold text-slate-900"><span aria-hidden="true">{{ $selected->icon }}</span> {{ $selected->title }}</h3>
                        <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-ube-100 text-ube-800">{{ $selected->form_id }}</span>
                    </div>
                    <p class="text-slate-700 leading-relaxed">{{ $selected->description }}</p>
                    <dl class="space-y-2">
                        <div><dt class="font-semibold text-slate-500">Processing tier</dt><dd>{{ $tiers[$selected->tier] ?? $selected->tier }}</dd></div>
                        <div><dt class="font-semibold text-slate-500">Process step</dt><dd>{{ $selected->connector_label ?: '—' }}</dd></div>
                        <div><dt class="font-semibold text-slate-500">Made from</dt><dd>{{ collect($selected->parent_form_ids)->map(fn ($id) => $titles[$id] ?? $id)->join(', ') ?: 'Harvested & graded tubers' }}</dd></div>
                        <div><dt class="font-semibold text-slate-500">Goes into</dt><dd>{{ $children->pluck('title')->join(', ') ?: '—' }}</dd></div>
                    </dl>
                @else
                    <p class="text-slate-400">No product forms in the sheet yet.</p>
                @endif
            </aside>
        </div>
    </x-card>
</x-layouts.app>
