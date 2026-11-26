@props(['actor', 'linked' => true])
<article class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
    <div>
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-lg bg-ube-100 text-ube-800">{{ $actor->record_id }} • {{ $actor->type }}</span>
            <x-badge :value="$actor->evidence_stage" />
        </div>
        <h2 class="text-sm font-bold text-slate-900">
            @if ($linked)<a href="{{ route('actors.show', $actor) }}" class="hover:text-ube-700 hover:underline">{{ $actor->organization }}</a>@else{{ $actor->organization }}@endif
        </h2>
        <p class="text-xs text-slate-500 mt-0.5">{{ $actor->contact_person }} @if ($actor->contact_person) • @endif {{ $actor->location() }}</p>
        <dl class="mt-3 pt-3 border-t border-slate-100 space-y-1.5 text-xs">
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Variety/Spec</dt><dd class="font-semibold text-right">{{ $actor->variety ?: '—' }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Scale/Volume</dt><dd class="font-mono font-semibold text-ube-700 text-right">{{ $actor->volume_text ?: '—' }}</dd></div>
        </dl>
        @if ($actor->note)<p class="mt-3 text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100">{{ $actor->note }}</p>@endif
    </div>

    <div class="mt-4 text-xs">
        @if ($verification = $actor->activeVerification)
            <p class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-emerald-800">
                <strong>✓ KII verified</strong> by {{ $verification->office->name }} on {{ $verification->verified_at->format('M j, Y') }}
                @if ($verification->remarks)<span class="block text-emerald-900/80">{{ $verification->remarks }}</span>@endif
            </p>
            @can('users.manage')
                <form method="POST" action="{{ route('actors.revoke', $actor) }}" class="mt-2 text-right" data-confirm="Remove the KII verification of {{ $actor->record_id }}?">
                    @csrf @method('DELETE')
                    <button class="font-semibold text-rose-700 hover:underline">Remove verification</button>
                </form>
            @endcan
        @else
            @can('kii.verify')
                <form method="POST" action="{{ route('actors.verify', $actor) }}" class="flex gap-2" data-confirm="Mark {{ $actor->record_id }} as KII verified?">
                    @csrf
                    <label class="sr-only" for="remarks-{{ $actor->record_id }}">Remarks for {{ $actor->record_id }} (optional)</label>
                    <input id="remarks-{{ $actor->record_id }}" name="remarks" maxlength="500" placeholder="Remarks (optional)" class="field flex-1">
                    <x-button class="shrink-0">✓ Mark KII Verified</x-button>
                </form>
            @endcan
        @endif
    </div>
</article>
