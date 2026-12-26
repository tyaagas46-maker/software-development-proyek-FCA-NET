@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
])

@php
    $variants = [
        'primary' => 'bg-brand text-white border-transparent hover:bg-brand-hover focus-visible:ring-brand shadow-2xs',
        'secondary' => 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-slate-400 shadow-2xs',
        'ghost' => 'bg-transparent text-slate-600 border-transparent hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-slate-400',
        'danger' => 'bg-rose-600 text-white border-transparent hover:bg-rose-700 focus-visible:ring-rose-500 shadow-2xs',
        'danger-outline' => 'bg-white text-rose-600 border-rose-200 hover:bg-rose-50 hover:border-rose-300 focus-visible:ring-rose-500',
        'success' => 'bg-emerald-600 text-white border-transparent hover:bg-emerald-700 focus-visible:ring-emerald-500 shadow-2xs',
    ];

    $sizes = [
        'xs' => 'px-2.5 py-1 text-xs rounded-md',
        'sm' => 'px-3 py-1.5 text-xs rounded-lg',
        'md' => 'px-4 py-2 text-sm rounded-lg',
    ];

    $classes = 'inline-flex items-center justify-center gap-1.5 font-medium border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none cursor-pointer '
        . ($variants[$variant] ?? $variants['primary']) . ' '
        . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
