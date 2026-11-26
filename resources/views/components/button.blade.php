@props(['variant' => 'primary', 'href' => null])
@php
    $classes = 'inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold transition disabled:opacity-50 '.match ($variant) {
        'secondary' => 'bg-white border border-slate-300 text-slate-700 hover:border-ube-500 hover:text-ube-700',
        'danger' => 'bg-rose-50 text-rose-700 hover:bg-rose-100',
        default => 'bg-ube-700 text-white hover:bg-ube-800 shadow-sm',
    };
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
