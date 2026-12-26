@props([
    'name',
    'label' => null,
    'id' => null,
    'hint' => null,
])

@php
    $selectId = $id ?? $name;
    $hasError = $errors->has($name);
    $baseClass = 'block w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-slate-900 transition focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500';
    $stateClass = $hasError
        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
        : 'border-slate-300 focus:border-brand focus:ring-brand/20';
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $selectId }}" class="block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($attributes->has('required'))
                <span class="text-rose-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        {{ $attributes->merge(['class' => "{$baseClass} {$stateClass}"]) }}
    >
        {{ $slot }}
    </select>

    @if ($hint && !$hasError)
        <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
