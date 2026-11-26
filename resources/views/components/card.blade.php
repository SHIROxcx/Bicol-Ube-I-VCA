@props(['title' => null, 'subtitle' => null])
<section {{ $attributes->class('bg-white rounded-2xl border border-slate-200 shadow-sm p-5') }}>
    @if ($title)
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">{{ $title }}</h2>
                @if ($subtitle)<p class="text-xs text-slate-500">{{ $subtitle }}</p>@endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    {{ $slot }}
</section>
