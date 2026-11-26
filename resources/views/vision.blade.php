<x-layouts.app>
    <div class="space-y-6">
        <x-card :title="'Bicol Ube Industry Competitiveness Vision'.($targetYear ? ' ('.$targetYear.')' : '')" subtitle="Drafted following Section 8 of the RPCO 5 Cassava I-VCA template.">
            <x-slot:actions>
                <x-button type="button" data-copy="summary-text">Copy Vision & Goals Summary</x-button>
            </x-slot:actions>
            <div class="rounded-2xl bg-gradient-to-r from-ube-900 via-ube-800 to-ube-700 text-white p-6 shadow-md">
                <p class="text-[11px] font-bold uppercase tracking-widest text-ube-200 mb-2">Draft Competitiveness Vision Statement</p>
                <p class="text-base sm:text-lg font-semibold leading-relaxed italic">{{ $statement ? "“{$statement}”" : 'No vision statement in the sheet yet.' }}</p>
            </div>
            <textarea id="summary-text" class="sr-only" readonly tabindex="-1" aria-hidden="true">{{ $summary }}</textarea>
        </x-card>

        <x-card :title="'Strategic Goals & Performance Indicators ('.($baselineYear ?: 'Baseline').' → '.($targetYear ?: 'Target').')'" subtitle="Quantifiable targets for Section 8 (Competitive Directions).">
            <div class="overflow-x-auto">
                <table class="vca-table">
                    <thead>
                    <tr>
                        <th scope="col">Strategic Pillar</th>
                        <th scope="col">Performance Indicator</th>
                        <th scope="col" class="text-right">{{ $baselineYear }} Baseline</th>
                        <th scope="col" class="text-right">Target</th>
                        <th scope="col">Unit / Basis</th>
                        <th scope="col">Lead / Partner</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($goals as $goal)
                        <tr>
                            <td><span class="px-2 py-0.5 rounded-lg bg-ube-100 text-ube-800 font-semibold text-[11px]">{{ $goal->pillar }}</span></td>
                            <td class="font-bold text-slate-900">{{ $goal->indicator }}</td>
                            <td class="text-right font-mono">{{ $goal->baseline ?? '—' }}</td>
                            <td class="text-right font-mono font-extrabold text-emerald-700">{{ $goal->target ?? '—' }} @if ($goal->target_year ?? $targetYear)<span class="block text-[10px] font-semibold text-slate-500">by {{ $goal->target_year ?? $targetYear }}</span>@endif</td>
                            <td>{{ $goal->unit }}</td>
                            <td class="font-medium">{{ $goal->lead_office }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-slate-400 py-8">No goals in the sheet yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>
