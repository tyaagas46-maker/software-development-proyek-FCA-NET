<x-layouts.app title="Matriks Pembayaran {{ $tahun }}">
    <x-page-header
        title="Matriks Pembayaran ({{ $tahun }})"
        subtitle="Pantau status pembayaran seluruh pelanggan dari Januari hingga Desember dalam satu tampilan buku kas."
    >
        <x-slot:actions>
            <x-button
                :href="route('admin.laporan.export-matriks', array_filter([
                    'tahun' => $tahun,
                    'search' => request('search'),
                    'siklus_tagihan' => request('siklus_tagihan'),
                    'status' => request('status'),
                ], fn ($v) => filled($v)))"
                variant="secondary"
                size="sm"
            >
                Unduh CSV ({{ $tahun }})
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter Bar --}}
    <section class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('admin.matriks.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label for="matriks-tahun" class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
                <select
                    id="matriks-tahun"
                    name="tahun"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
                    @foreach ($daftarTahun as $th)
                        <option value="{{ $th }}" @selected($tahun === $th)>{{ $th }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="matriks-search" class="block text-xs font-medium text-slate-600 mb-1">Pelanggan</label>
                <input
                    id="matriks-search"
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Nama atau No. HP"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
            </div>

            <div>
                <label for="matriks-siklus" class="block text-xs font-medium text-slate-600 mb-1">Siklus</label>
                <select
                    id="matriks-siklus"
                    name="siklus_tagihan"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
                    <option value="">Semua Siklus</option>
                    <option value="5" @selected(request('siklus_tagihan') == '5')>Tanggal 5</option>
                    <option value="21" @selected(request('siklus_tagihan') == '21')>Tanggal 21</option>
                </select>
            </div>

            <div>
                <label for="matriks-status" class="block text-xs font-medium text-slate-600 mb-1">Status Pelanggan</label>
                <select
                    id="matriks-status"
                    name="status"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <x-button type="submit" size="sm" class="flex-1 sm:flex-initial">
                    Filter
                </x-button>
                <x-button :href="route('admin.matriks.index')" variant="ghost" size="sm">
                    Reset
                </x-button>
            </div>
        </form>
    </section>

    {{-- Legenda Status --}}
    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
        <span class="font-medium text-slate-700">Keterangan:</span>
        <span class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded bg-emerald-100 border border-emerald-300"></span> Lunas
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded bg-amber-100 border border-amber-300"></span> Kurang Bayar
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded bg-rose-100 border border-rose-300"></span> Menunggak
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded bg-slate-100 border border-slate-300"></span> Belum Bayar
        </span>
        <span class="text-slate-400">&bull; Klik kotak bulan untuk melihat rincian atau mencatat pembayaran.</span>
    </div>

    {{-- Matriks Table --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="sticky left-0 z-10 bg-slate-50 border-r border-slate-200 px-4 py-3 text-left font-medium min-w-[190px]">
                            Pelanggan
                        </th>
                        <th class="px-3 py-3 text-center font-medium whitespace-nowrap">Siklus</th>
                        <th class="px-3 py-3 text-right font-medium whitespace-nowrap border-r border-slate-200">Tarif</th>
                        @foreach ($daftarBulan as $namaBulan)
                            <th class="px-2.5 py-3 text-center font-medium whitespace-nowrap min-w-[78px]">{{ $namaBulan }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @php
                        $formatRingkas = function (int $nominal): string {
                            if ($nominal >= 1000 && $nominal % 1000 === 0) {
                                return number_format($nominal / 1000, 0, ',', '.') . 'rb';
                            }
                            if ($nominal >= 1000) {
                                return rtrim(rtrim(number_format($nominal / 1000, 2, ',', '.'), '0'), ',') . 'rb';
                            }
                            return 'Rp' . number_format($nominal, 0, ',', '.');
                        };
                    @endphp
                    @forelse ($pelanggans as $p)
                        <tr class="group hover:bg-slate-50/60">
                            <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 border-r border-slate-200 px-4 py-2.5 text-left">
                                <p class="font-medium text-slate-900 whitespace-nowrap">{{ $p->nama }}</p>
                                <p class="text-[11px] text-slate-500 whitespace-nowrap">{{ $p->no_hp ?: 'Belum ada HP' }} &bull; {{ $p->paket->kecepatan_label }}</p>
                            </td>
                            <td class="px-3 py-2.5 text-center text-slate-600 whitespace-nowrap">Tgl {{ $p->siklus_tagihan }}</td>
                            <td class="px-3 py-2.5 text-right font-medium text-slate-700 tabular-nums whitespace-nowrap border-r border-slate-200">
                                {{ $formatRingkas($p->tarif_aktif) }}
                            </td>

                            @foreach ($daftarBulan as $angkaBulan => $namaBulan)
                                @php
                                    $periodeSel = sprintf('%04d-%02d', $tahun, $angkaBulan);
                                    $tagihanSel = $matriksTagihan->get($p->id)?->get($periodeSel);
                                @endphp

                                @if ($tagihanSel)
                                    @php
                                        $metodeList = $tagihanSel->pembayaranAktif->pluck('metode')->unique();
                                        $labelMetode = match (true) {
                                            $metodeList->count() > 1 => 'Tunai+TF',
                                            $metodeList->first() === 'transfer' => 'TF',
                                            $metodeList->first() === 'tunai' => 'Tunai',
                                            default => '',
                                        };

                                        $cellClass = match ($tagihanSel->status_kode) {
                                            'lunas' => 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100',
                                            'kurang_bayar' => 'bg-amber-50 text-amber-800 hover:bg-amber-100',
                                            'menunggak' => 'bg-rose-50 text-rose-800 hover:bg-rose-100',
                                            default => 'bg-slate-100 text-slate-700 hover:bg-slate-200/75',
                                        };
                                    @endphp
                                    <td class="p-1 text-center align-middle border-l border-slate-100">
                                        <a href="{{ route('admin.tagihan.show', $tagihanSel) }}"
                                           title="Klik untuk melihat rincian atau mencatat pembayaran"
                                           class="block rounded-md px-1.5 py-1.5 transition {{ $cellClass }}">
                                            @if ($tagihanSel->status_kode === 'lunas')
                                                <span class="font-semibold tabular-nums whitespace-nowrap">&#10003; {{ $formatRingkas($tagihanSel->total_terbayar) }}</span>
                                                @if ($labelMetode)
                                                    <span class="block text-[10px] opacity-80">{{ $labelMetode }}</span>
                                                @endif
                                            @elseif ($tagihanSel->status_kode === 'kurang_bayar')
                                                <span class="font-semibold tabular-nums whitespace-nowrap">-{{ $formatRingkas($tagihanSel->sisa_tagihan) }}</span>
                                                @if ($labelMetode)
                                                    <span class="block text-[10px] opacity-80">{{ $labelMetode }}</span>
                                                @endif
                                            @elseif ($tagihanSel->status_kode === 'menunggak')
                                                <span class="font-medium">Menunggak</span>
                                            @else
                                                <span>Belum</span>
                                            @endif
                                        </a>
                                    </td>
                                @else
                                    <td class="px-2 py-2.5 text-center text-slate-300 border-l border-slate-100">-</td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="px-5 py-8 text-center text-sm text-slate-500">
                                Tidak ada pelanggan yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pelanggans->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/50">
                {{ $pelanggans->links() }}
            </div>
        @endif
    </section>
</x-layouts.app>
