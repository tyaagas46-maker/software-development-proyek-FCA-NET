<x-layouts.app title="Dashboard Admin">
    <x-page-header
        title="Dashboard Admin"
        subtitle="Ringkasan pelanggan, tagihan periode {{ $ringkasanTagihan['periode_label'] }}, dan daftar tunggakan."
    >
        <x-slot:actions>
            <x-button :href="route('admin.tagihan.index')" variant="secondary" size="sm">
                Kelola Tagihan
            </x-button>
            <x-button :href="route('admin.pelanggan.create')" size="sm">
                + Tambah Pelanggan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- KPI Cards --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card
            label="Total Pelanggan"
            :value="$totalPelanggan"
            :subtext="'Aktif: ' . $pelangganAktif . ' • Nonaktif: ' . $pelangganNonaktif . ' • ' . $totalPaket . ' Paket'"
        />
        <x-stat-card
            label="Pelanggan per Siklus"
            :value="$siklus5 . ' / ' . $siklus21"
            subtext="Tanggal 5 ({{ $siklus5 }}) • Tanggal 21 ({{ $siklus21 }})"
        />
        <x-stat-card
            label="Tagihan {{ $ringkasanTagihan['periode_label'] }}"
            :value="'Rp' . number_format($ringkasanTagihan['total_nominal'], 0, ',', '.')"
            :subtext="'Terbayar: Rp' . number_format($ringkasanTagihan['total_terbayar'], 0, ',', '.') . ' • Sisa: Rp' . number_format($ringkasanTagihan['total_sisa'], 0, ',', '.') . ($ringkasanTagihan['total_lebih_bayar'] > 0 ? ' • Lebih bayar: Rp' . number_format($ringkasanTagihan['total_lebih_bayar'], 0, ',', '.') : '')"
        />
        <x-stat-card
            label="Kas Masuk Bulan Ini"
            :value="'Rp' . number_format($kasMasukBulanIni, 0, ',', '.')"
            subtext="Total pembayaran masuk selama bulan ini"
            tone="accent"
        />
    </section>

    {{-- Status Tagihan Bulan Ini --}}
    <section class="bg-white border border-slate-200 rounded-xl p-5 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Status Tagihan ({{ $ringkasanTagihan['periode_label'] }})</h2>
                <p class="text-xs text-slate-500">Total {{ $ringkasanTagihan['jumlah_tagihan'] }} tagihan pada periode ini.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                    Lunas <strong class="tabular-nums">{{ $ringkasanTagihan['lunas'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                    Kurang Bayar <strong class="tabular-nums">{{ $ringkasanTagihan['kurang_bayar'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">
                    Menunggak <strong class="tabular-nums">{{ $ringkasanTagihan['menunggak'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-500/20">
                    Belum Bayar <strong class="tabular-nums">{{ $ringkasanTagihan['belum_bayar'] }}</strong>
                </span>
            </div>
        </div>
    </section>

    {{-- Daftar Penunggak --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    Daftar Tunggakan
                    <span class="ml-1.5 inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">
                        {{ $totalPenunggakSemua }} Tagihan
                    </span>
                </h2>
                <p class="text-xs text-slate-500">Menampilkan 15 tagihan menunggak terlama.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button :href="route('admin.tagihan.index', ['periode' => '', 'status' => 'menunggak'])" variant="ghost" size="xs">
                    Lihat Semua Tunggakan
                </x-button>
                <x-button :href="route('admin.pengingat.index', ['status' => 'menunggak', 'periode' => ''])" variant="secondary" size="xs">
                    Buka Pengingat WA
                </x-button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Pelanggan</th>
                        <th class="px-5 py-3">Periode</th>
                        <th class="px-5 py-3">Jatuh Tempo</th>
                        <th class="px-5 py-3 text-right">Sisa Tagihan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($daftarPenunggak as $t)
                        <tr class="hover:bg-slate-50/75 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $t->pelanggan->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $t->pelanggan->no_hp ?: 'No. HP belum ada' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap">{{ $t->periode_label }}</td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-rose-700 tabular-nums whitespace-nowrap">
                                Rp{{ number_format($t->sisa_tagihan, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <x-button :href="route('admin.tagihan.show', $t)" variant="secondary" size="xs">
                                    Lihat &amp; Bayar
                                </x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">
                                Tidak ada tagihan yang menunggak.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
