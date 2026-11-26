@props(['value'])
@php
    // One colour map for evidence stages, section and channel statuses, tiers and sync results.
    $colour = match ($value) {
        'Validated' => 'bg-emerald-600 text-white',
        'Active Lead' => 'bg-ube-600 text-white',
        'Sample Tested', 'Field Verified', 'Draft Ready', 'success' => 'bg-emerald-100 text-emerald-800',
        'Discussion Held' => 'bg-ube-100 text-ube-800',
        'In Progress', 'Projected', 'Enabling', 'running' => 'bg-blue-100 text-blue-800',
        'Reported Lead', 'Conditional', 'To Audit', 'partial', 'warning' => 'bg-amber-100 text-amber-800',
        'Immediate', 'failed', 'error' => 'bg-rose-100 text-rose-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp
<span {{ $attributes->class("inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold $colour") }}>{{ $value }}</span>
