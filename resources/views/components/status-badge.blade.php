@props([
    'status' => '',
    'label' => null,
])

@php
    $styles = match ($status) {
        'lunas', 'aktif', 'sah' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'kurang_bayar' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'menunggak', 'nonaktif', 'dibatalkan' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    };

    $text = $label ?? match ($status) {
        'lunas' => 'Lunas',
        'kurang_bayar' => 'Kurang Bayar',
        'menunggak' => 'Menunggak',
        'belum_bayar' => 'Belum Bayar',
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
        'sah' => 'Sah',
        'dibatalkan' => 'Dibatalkan',
        default => ucfirst(str_replace('_', ' ', (string) $status)),
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {$styles}"]) }}>
    {{ $text }}
</span>
