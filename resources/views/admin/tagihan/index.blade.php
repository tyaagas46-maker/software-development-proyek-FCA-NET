<x-layouts.app title="Daftar Tagihan">
    <x-page-header
        title="Daftar Tagihan Bulanan"
        subtitle="Buat tagihan bulanan per periode, pantau status pembayaran, dan catat pelunasan."
    />

    {{-- Generate & Filter Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- Generate Tagihan --}}
        <section class="lg:col-span-4 bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <form action="{{ route('admin.tagihan.generate') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label for="generate-periode" class="block text-xs font-medium text-slate-700 mb-1">
                        Buat Tagihan Periode
                    </label>
                    <div class="flex items-center gap-2">
                        <input
                            id="generate-periode"
                            type="month"
                            name="periode"
                            value="{{ $periode ?: now()->format('Y-m') }}"
                            required
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                        >
                        <x-button type="submit" size="sm" class="shrink-0">
                            Buat Tagihan
                        </x-button>
                    </div>
                </div>
                <p class="text-xs text-slate-500">Membuat tagihan otomatis bagi pelanggan aktif yang belum tertagih di periode ini.</p>
            </form>
        </section>

        {{-- Filter Tagihan --}}
        <section class="lg:col-span-8 bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <form method="GET" action="{{ route('admin.tagihan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label for="filter-periode" class="block text-xs font-medium text-slate-600 mb-1">Periode</label>
                    <input
                        id="filter-periode"
                        type="month"
                        name="periode"
                        value="{{ $periode }}"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                </div>

                <div>
                    <label for="filter-search" class="block text-xs font-medium text-slate-600 mb-1">Pelanggan</label>
                    <input
                        id="filter-search"
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Nama atau No. HP"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                </div>

                <div>
                    <label for="filter-siklus" class="block text-xs font-medium text-slate-600 mb-1">Siklus</label>
                    <select
                        id="filter-siklus"
                        name="siklus_tagihan"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua Siklus</option>
                        <option value="5" @selected(request('siklus_tagihan') == '5')>Tanggal 5</option>
                        <option value="21" @selected(request('siklus_tagihan') == '21')>Tanggal 21</option>
                    </select>
                </div>

                <div>
                    <label for="filter-status" class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                    <select
                        id="filter-status"
                        name="status"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua Status</option>
                        <option value="belum_bayar" @selected(request('status') === 'belum_bayar')>Belum Bayar</option>
                        <option value="menunggak" @selected(request('status') === 'menunggak')>Menunggak</option>
                        <option value="kurang_bayar" @selected(request('status') === 'kurang_bayar')>Kurang Bayar</option>
                        <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <x-button type="submit" size="sm" class="flex-1 sm:flex-initial">
                        Filter
                    </x-button>
                    <x-button :href="route('admin.tagihan.index')" variant="ghost" size="sm">
                        Reset
                    </x-button>
                </div>
            </form>
        </section>
    </div>

    {{-- Ringkasan --}}
    @if ($ringkasan)
        <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-2xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                <div>
                    <span class="text-slate-500">Periode:</span>
                    <strong class="text-slate-900 ml-1">{{ $ringkasan['periode_label'] }}</strong>
                </div>
                <div>
                    <span class="text-slate-500">Total Tagihan:</span>
                    <strong class="text-slate-900 tabular-nums ml-1">Rp{{ number_format($ringkasan['total_nominal'], 0, ',', '.') }}</strong>
                </div>
                <div>
                    <span class="text-slate-500">Terbayar:</span>
                    <strong class="text-emerald-700 tabular-nums ml-1">Rp{{ number_format($ringkasan['total_terbayar'], 0, ',', '.') }}</strong>
                </div>
                @if ($ringkasan['total_lebih_bayar'] > 0)
                    <div>
                        <span class="text-slate-500">Lebih Bayar:</span>
                        <strong class="text-blue-700 tabular-nums ml-1">Rp{{ number_format($ringkasan['total_lebih_bayar'], 0, ',', '.') }}</strong>
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                    Lunas: <strong class="tabular-nums">{{ $ringkasan['lunas'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                    Kurang Bayar: <strong class="tabular-nums">{{ $ringkasan['kurang_bayar'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">
                    Menunggak: <strong class="tabular-nums">{{ $ringkasan['menunggak'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-700 ring-1 ring-inset ring-slate-500/20">
                    Belum Bayar: <strong class="tabular-nums">{{ $ringkasan['belum_bayar'] }}</strong>
                </span>
            </div>
        </section>
    @endif

    {{-- Table --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Pelanggan</th>
                        <th class="px-5 py-3">Periode</th>
                        <th class="px-5 py-3">Jatuh Tempo</th>
                        <th class="px-5 py-3 text-right">Tagihan</th>
                        <th class="px-5 py-3 text-right">Terbayar</th>
                        <th class="px-5 py-3 text-right">Sisa</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tagihans as $t)
                        <tr class="hover:bg-slate-50/75 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $t->pelanggan->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $t->pelanggan->no_hp ?: 'No. HP belum ada' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap">{{ $t->periode_label }}</td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums whitespace-nowrap">Rp{{ number_format($t->jumlah_tagihan, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums whitespace-nowrap">
                                Rp{{ number_format($t->total_terbayar, 0, ',', '.') }}
                                @if ($t->lebih_bayar > 0)
                                    <span class="block text-[11px] font-medium text-blue-700">+Rp{{ number_format($t->lebih_bayar, 0, ',', '.') }} lebih</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">Rp{{ number_format($t->sisa_tagihan, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$t->status_kode" :label="$t->status_label" />
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <x-button :href="route('admin.tagihan.show', $t)" variant="secondary" size="xs">
                                    Lihat &amp; Bayar
                                </x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-slate-500">
                                Tidak ada tagihan yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tagihans->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/50">
                {{ $tagihans->links() }}
            </div>
        @endif
    </section>
</x-layouts.app>
