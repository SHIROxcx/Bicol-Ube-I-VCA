<x-layouts.app>
    <x-card title="VCA Evidence Register & Policy Reference Library" subtitle="Regional records, laws, DA issuances, PNS standards, and attributed commercial and research sources.">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @forelse ($references as $reference)
                <article class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="font-mono text-[11px] font-bold text-ube-700">{{ $reference->ref_id }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-ube-100 text-ube-800">{{ $reference->category }}</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">
                        @if ($reference->url)
                            <a href="{{ $reference->url }}" target="_blank" rel="noopener noreferrer" class="hover:text-ube-700 hover:underline">{{ $reference->title }} <span class="text-xs text-ube-600" aria-hidden="true">↗</span></a>
                        @else
                            {{ $reference->title }}
                        @endif
                    </h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $reference->description }}</p>
                    <p class="mt-3 pt-2 border-t border-slate-100 text-[10px] font-mono text-slate-400 truncate">{{ $reference->url ?: 'Internal file' }}</p>
                </article>
            @empty
                <p class="text-sm text-slate-400">No references in the sheet yet.</p>
            @endforelse
        </div>
    </x-card>
</x-layouts.app>
