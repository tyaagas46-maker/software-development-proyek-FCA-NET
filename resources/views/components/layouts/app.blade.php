@props([
    'title' => 'FCA Net',
])

@php
    $user = auth()->user();
    $isAdmin = $user && $user->isAdmin();

    $adminNav = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
        ['label' => 'Pelanggan', 'route' => 'admin.pelanggan.index', 'active' => 'admin.pelanggan.*'],
        ['label' => 'Paket', 'route' => 'admin.paket.index', 'active' => 'admin.paket.*'],
        ['label' => 'Tagihan', 'route' => 'admin.tagihan.index', 'active' => 'admin.tagihan.*'],
        ['label' => 'Rekap Pembayaran', 'route' => 'admin.matriks.index', 'active' => 'admin.matriks.*'],
        ['label' => 'Pengingat WA', 'route' => 'admin.pengingat.index', 'active' => 'admin.pengingat.*'],
        ['label' => 'Laporan', 'route' => 'admin.laporan.index', 'active' => 'admin.laporan.*'],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — FCA Net</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-ink flex flex-col">
    {{-- Top Navigation --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                {{-- Brand --}}
                <div class="flex items-center gap-6">
                    <a href="{{ $isAdmin ? route('admin.dashboard') : route('pelanggan.dashboard') }}"
                       class="flex items-center gap-2.5 shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand rounded-lg">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-brand text-white">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z" />
                            </svg>
                        </span>
                        <span class="leading-tight">
                            <span class="block text-sm font-semibold tracking-tight text-slate-900">FCA Net</span>
                            <span class="block text-[11px] text-slate-500">Karangpakis</span>
                        </span>
                    </a>

                    {{-- Desktop Nav --}}
                    @if ($isAdmin)
                        <nav class="hidden lg:flex items-center gap-1" aria-label="Navigasi Admin">
                            @foreach ($adminNav as $item)
                                @php $isActive = request()->routeIs($item['active']); @endphp
                                <a href="{{ route($item['route']) }}"
                                   class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ $isActive ? 'bg-brand-subtle text-brand' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    @elseif ($user)
                        <nav class="hidden sm:flex items-center gap-1" aria-label="Navigasi Pelanggan">
                            <a href="{{ route('pelanggan.dashboard') }}"
                               class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('pelanggan.*') ? 'bg-brand-subtle text-brand' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                                Portal Pelanggan
                            </a>
                        </nav>
                    @endif
                </div>

                {{-- Right User & Mobile Toggle --}}
                <div class="flex items-center gap-3">
                    @if ($user)
                        <div class="hidden sm:flex items-center gap-3">
                            <div class="text-right leading-tight">
                                <p class="text-xs font-medium text-slate-900">{{ $user->nama }}</p>
                                <p class="text-[11px] text-slate-500 capitalize">{{ $user->role }}</p>
                            </div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand transition cursor-pointer">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- Mobile Menu Button --}}
                    <button type="button"
                            data-mobile-menu-toggle
                            aria-expanded="false"
                            aria-label="Buka menu navigasi"
                            class="{{ $isAdmin ? 'lg:hidden' : 'sm:hidden' }} inline-flex items-center justify-center p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand transition">
                        <svg data-icon-open class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                        <svg data-icon-close class="h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Navigation Drawer --}}
        <div data-mobile-menu class="hidden {{ $isAdmin ? 'lg:hidden' : 'sm:hidden' }} border-t border-slate-200 bg-white">
            <div class="max-w-7xl mx-auto px-4 py-3 space-y-1">
                @if ($isAdmin)
                    @foreach ($adminNav as $item)
                        @php $isActive = request()->routeIs($item['active']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="block px-3 py-2 rounded-lg text-sm font-medium transition {{ $isActive ? 'bg-brand-subtle text-brand' : 'text-slate-700 hover:bg-slate-100' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                @elseif ($user)
                    <a href="{{ route('pelanggan.dashboard') }}"
                       class="block px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('pelanggan.*') ? 'bg-brand-subtle text-brand' : 'text-slate-700 hover:bg-slate-100' }}">
                        Portal Pelanggan
                    </a>
                @endif

                @if ($user)
                    <div class="pt-3 mt-2 border-t border-slate-100 flex items-center justify-between px-3">
                        <div>
                            <p class="text-sm font-medium text-slate-900">{{ $user->nama }}</p>
                            <p class="text-xs text-slate-500 capitalize">{{ $user->role }}</p>
                        </div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                Keluar
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
            <x-flash-messages />
            {{ $slot }}
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <span>FCA Net Karangpakis</span>
            <span>Sistem Pengelolaan Pelanggan &amp; Tagihan WiFi</span>
        </div>
    </footer>
</body>
</html>
