<x-layouts.app>
    <x-card title="PRDP Scale-Up I-VCA Chapter Tracker (Sections 1–11)" subtitle="Status, progress and document links come from the sheet.">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($sections as $section)
                <article class="rounded-2xl border border-slate-200 p-4 bg-slate-50/50 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-ube-700">{{ $section->number }}</span>
                            <x-badge :value="$section->status" />
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 mt-1">{{ $section->title }}</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ $section->note }}</p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-200/70">
                        <div class="flex items-center justify-between text-[11px] mb-1.5">
                            <span class="text-slate-500">Lead: <strong class="text-slate-700">{{ $section->lead_office ?: '—' }}</strong></span>
                            <span class="font-bold text-ube-700">{{ $section->percent }}%</span>
                        </div>
                        <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden mb-3" role="progressbar" aria-label="{{ $section->number }} progress" aria-valuenow="{{ $section->percent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full bg-ube-600 rounded-full" style="width: {{ $section->percent }}%"></div>
                        </div>
                        @if ($section->google_doc_url)
                            <x-button variant="secondary" :href="$section->google_doc_url" target="_blank" rel="noopener noreferrer" class="w-full">Google Doc ↗</x-button>
                        @else
                            <p class="text-[11px] text-slate-400 text-center py-2">No document linked yet</p>
                        @endif
                    </div>
                </article>
            @empty
                <p class="text-sm text-slate-400">No sections in the sheet yet.</p>
            @endforelse
        </div>
    </x-card>
</x-layouts.app>
