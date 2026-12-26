@props([
    'title',
    'subtitle' => null,
    'backUrl' => null,
    'backLabel' => 'Kembali',
])

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="space-y-1">
        @if ($backUrl)
            <a href="{{ $backUrl }}"
               class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-900 transition mb-1">
                <span aria-hidden="true">&larr;</span>
                <span>{{ $backLabel }}</span>
            </a>
        @endif
        <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-sm text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</div>
