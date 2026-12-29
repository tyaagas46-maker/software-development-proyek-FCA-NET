<x-layouts.app title="Laporan Bulanan {{ $namaBulan }}">
    <x-page-header
        title="Laporan Bulanan ({{ $namaBulan }})"
        subtitle="Ringkasan kas masuk, rekap tagihan dan tunggakan, serta unduh laporan CSV."
        :back-url="route('admin.dashboard')"
        back-label="Kembali ke Dashboard"
    />

    {{-- Filter & Export Bar --}}
    <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-2xs flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="laporan-periode" class="block text-xs font-medium text-slate-600 mb-1">Pilih Bulan</label>
                <input
                    id="laporan-periode"
                    type="month"
                    name="periode"
                    value="{{ $periode }}"
                    class="block rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
            </div>
            <x-button type="submit" size="sm">
                Tampilkan
            </x-button>
        </form>

        <div class="space-y-1.5">
            <p class="text-xs font-medium text-slate-500">Unduh Laporan (CSV)</p>
            <div class="flex flex-wrap items-center gap-2">
                <x-button :href="route('admin.laporan.export-matriks', ['tahun' => $tahun])" variant="secondary" size="xs">
                    Matriks {{ $tahun }}
                </x-button>
                <x-button :href="route('admin.laporan.export-pendapatan', ['periode' => $periode])" variant="secondary" size="xs">
                    Pendapatan ({{ $periode }})
                </x-button>
                <x-button :href="route('admin.laporan.export-tunggakan', ['periode' => $periode])" variant="secondary" size="xs">
                    Tunggakan ({{ $periode }})
                </x-button>
            </div>
        </div>
    </section>

    {{-- Ringkasan Pendapatan --}}
    <section class="space-y-4">
        <div>
            <h2 class="text-base font-semibold text-slate-900">1. Kas Masuk Bulan {{ $namaBulan }}</h2>
            <p class="text-xs text-slate-500">Berdasarkan tanggal pembayaran yang dicatat.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card
                label="Total Kas Masuk"
                :value="'Rp' . number_format($pendapatan['total'], 0, ',', '.')"
                :subtext="$pendapatan['jumlah_transaksi'] . ' transaksi'"
                tone="accent"
            />
            <x-stat-card
                label="Pembayaran Tunai"
                :value="'Rp' . number_format($pendapatan['tunai'], 0, ',', '.')"
            />
            <x-stat-card
                label="Pembayaran Transfer"
                :value="'Rp' . number_format($pendapatan['transfer'], 0, ',', '.')"
            />
        </div>

        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3">Tanggal Bayar</th>
                            <th class="px-5 py-3">Pelanggan</th>
                            <th class="px-5 py-3">Periode Tagihan</th>
                            <th class="px-5 py-3">Metode</th>
                            <th class="px-5 py-3 text-right">Nominal</th>
                            <th class="px-5 py-3">Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pembayarans as $b)
                            <tr class="hover:bg-slate-50/75 transition">
                                <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap">{{ $b->tanggal_bayar->format('d/m/Y') }}</td>
                                <td class="px-5 py-3.5 font-medium text-slate-900">{{ $b->tagihan->pelanggan->nama }}</td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $b->tagihan->periode_label }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        {{ strtoupper($b->metode) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-medium text-slate-900 tabular-nums whitespace-nowrap">
                                    Rp{{ number_format($b->jumlah_bayar, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $b->pencatat->nama }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-slate-500">
                                    Belum ada pembayaran masuk di bulan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Rekap Penagihan & Tunggakan --}}
    <section class="space-y-4">
        <div>
            <h2 class="text-base font-semibold text-slate-900">2. Rekap Penagihan &amp; Tunggakan Periode {{ $namaBulan }}</h2>
            <p class="text-xs text-slate-500">Daftar tagihan periode {{ $namaBulan }} yang belum lunas.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card
                label="Total Tagihan Periode"
                :value="'Rp' . number_format($rekapTagihan['total_nominal'], 0, ',', '.')"
                :subtext="$rekapTagihan['jumlah_tagihan'] . ' tagihan'"
            />
            <x-stat-card
                label="Total Terbayar"
                :value="'Rp' . number_format($rekapTagihan['total_terbayar'], 0, ',', '.')"
                :subtext="$rekapTagihan['total_lebih_bayar'] > 0 ? 'Lebih bayar: Rp' . number_format($rekapTagihan['total_lebih_bayar'], 0, ',', '.') : null"
                tone="success"
            />
            <x-stat-card
                label="Sisa Tunggakan"
                :value="'Rp' . number_format($rekapTagihan['total_tunggakan'], 0, ',', '.')"
                tone="danger"
            />
        </div>

        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3">Pelanggan</th>
                            <th class="px-5 py-3">Jatuh Tempo</th>
                            <th class="px-5 py-3 text-right">Tagihan</th>
                            <th class="px-5 py-3 text-right">Terbayar</th>
                            <th class="px-5 py-3 text-right">Sisa</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($belumLunas as $t)
                            <tr class="hover:bg-slate-50/75 transition">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-900">{{ $t->pelanggan->nama }}</p>
                                    <p class="text-xs text-slate-500 tabular-nums">{{ $t->pelanggan->no_hp ?: 'No. HP belum ada' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums whitespace-nowrap">Rp{{ number_format($t->jumlah_tagihan, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums whitespace-nowrap">Rp{{ number_format($t->total_terbayar, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold text-rose-700 tabular-nums whitespace-nowrap">Rp{{ number_format($t->sisa_tagihan, 0, ',', '.') }}</td>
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
                                <td colspan="7" class="px-5 py-8 text-center text-slate-500">
                                    Semua tagihan periode ini sudah lunas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-layouts.app>
