<x-layouts.app title="Portal Pelanggan">
    <x-page-header
        title="Portal Pelanggan"
        subtitle="Informasi layanan WiFi dan riwayat tagihan bulanan Anda."
    />

    @if (! $pelanggan)
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-800">
            Akun Anda belum terhubung dengan data pelanggan FCA Net. Silakan hubungi pengelola untuk bantuan.
        </div>
    @else
        {{-- Info Pelanggan & Paket --}}
        <section class="bg-white border border-slate-200 rounded-xl p-5 sm:p-6 shadow-2xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-semibold text-slate-900">{{ $pelanggan->nama }}</h2>
                        <x-status-badge :status="$pelanggan->status" />
                    </div>
                    <p class="text-sm text-slate-600">{{ $pelanggan->no_hp }} &bull; {{ $pelanggan->alamat }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-100 text-sm">
                <div>
                    <p class="text-xs text-slate-500">Paket Internet</p>
                    <p class="mt-0.5 font-medium text-slate-900">
                        {{ $pelanggan->paket->nama_paket }} ({{ $pelanggan->paket->kecepatan_mbps }} Mbps)
                    </p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Tarif Bulanan</p>
                    <p class="mt-0.5 font-medium text-slate-900 tabular-nums">
                        Rp{{ number_format($pelanggan->tarif_aktif, 0, ',', '.') }}
                    </p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Siklus Tagihan</p>
                    <p class="mt-0.5 font-medium text-slate-900">Setiap tanggal {{ $pelanggan->siklus_tagihan }}</p>
                </div>
            </div>
        </section>

        {{-- Bagian 1: Tagihan Aktif --}}
        <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Tagihan Saat Ini</h2>
                    <p class="text-xs text-slate-500">Tagihan yang belum lunas dan perlu dibayar.</p>
                </div>

                @if ($tagihanAktif->isNotEmpty())
                    <div class="inline-flex items-center gap-2 rounded-lg bg-rose-50 border border-rose-200 px-3 py-1.5 text-sm">
                        <span class="text-rose-700">Total Belum Lunas:</span>
                        <span class="font-semibold text-rose-800 tabular-nums">Rp{{ number_format($totalTagihanAktif, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>

            @if ($tagihanAktif->isEmpty())
                <div class="p-6 flex items-center gap-3 text-sm text-emerald-800 bg-emerald-50/50">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-semibold">&#10003;</span>
                    <div>
                        <p class="font-medium">Semua tagihan Anda sudah lunas.</p>
                        @if ($tagihanBulanIni)
                            <p class="text-xs text-emerald-700 mt-0.5">Tagihan {{ $tagihanBulanIni->periode_label }} sudah lunas.</p>
                        @endif
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                            <tr>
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
                            @foreach ($tagihanAktif as $t)
                                <tr class="hover:bg-slate-50/75 transition">
                                    <td class="px-5 py-3.5 font-medium text-slate-900 whitespace-nowrap">{{ $t->periode_label }}</td>
                                    <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                                    <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums whitespace-nowrap">Rp{{ number_format($t->jumlah_tagihan, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums whitespace-nowrap">Rp{{ number_format($t->total_terbayar, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">Rp{{ number_format($t->sisa_tagihan, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <x-status-badge :status="$t->status_kode" :label="$t->status_label" />
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <x-button :href="route('pelanggan.tagihan.show', $t)" variant="secondary" size="xs">
                                            Rincian
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Bagian 2: Riwayat Pembayaran 12 Bulan Terakhir --}}
        <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-semibold text-slate-900">Riwayat Tagihan &amp; Pembayaran (12 Bulan Terakhir)</h2>
                <p class="text-xs text-slate-500">Klik periode untuk melihat rincian pembayaran.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Jatuh Tempo</th>
                            <th class="px-5 py-3 text-right">Tagihan</th>
                            <th class="px-5 py-3 text-right">Terbayar</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Rincian Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($riwayatTagihan as $t)
                            <tr class="hover:bg-slate-50/75 transition">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('pelanggan.tagihan.show', $t) }}" class="font-medium text-brand hover:underline underline-offset-4">
                                        {{ $t->periode_label }}
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums whitespace-nowrap">Rp{{ number_format($t->jumlah_tagihan, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums whitespace-nowrap">Rp{{ number_format($t->total_terbayar, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <x-status-badge :status="$t->status_kode" :label="$t->status_label" />
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    @forelse ($t->pembayaranAktif as $bayar)
                                        <div class="whitespace-nowrap">
                                            {{ $bayar->tanggal_bayar->format('d/m/Y') }} &mdash;
                                            <span class="font-medium text-slate-800 tabular-nums">Rp{{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}</span>
                                            <span class="text-slate-500">({{ strtoupper($bayar->metode) }})</span>
                                        </div>
                                    @empty
                                        <span class="text-slate-400">-</span>
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-slate-500">
                                    Belum ada riwayat tagihan dalam 12 bulan terakhir.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-layouts.app>
