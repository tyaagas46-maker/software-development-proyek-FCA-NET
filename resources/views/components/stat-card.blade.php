@props([
    'label',
    'value',
    'subtext' => null,
    'tone' => 'default',
])

@php
    $valueColor = match ($tone) {
        'accent' => 'text-brand',
        'success' => 'text-emerald-700',
        'warning' => 'text-amber-700',
        'danger' => 'text-rose-700',
        default => 'text-slate-900',
    };
@endphp

<div {{ $attributes->merge(['class' => 'bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-2xs']) }}>
    <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
    <p class="mt-1.5 text-xl sm:text-2xl font-semibold tracking-tight tabular-nums {{ $valueColor }}">{{ $value }}</p>
    @if ($subtext)
        <p class="mt-1 text-xs text-slate-500">{{ $subtext }}</p>
    @endif
</div>
