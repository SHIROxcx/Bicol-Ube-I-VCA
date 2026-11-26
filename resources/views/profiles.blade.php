<x-layouts.app>
    <p class="text-xs text-slate-500 mb-4">Priority records (set with the <code>priority</code> column) plus field-verified and sample-tested records.</p>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse ($actors as $actor)
            <x-actor-card :actor="$actor" />
        @empty
            <p class="text-sm text-slate-400">No priority or verified records yet.</p>
        @endforelse
    </div>
</x-layouts.app>
