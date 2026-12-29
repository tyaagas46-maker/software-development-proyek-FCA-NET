<x-layouts.app title="Rincian Tagihan {{ $tagihan->periode_label }}">
    <x-page-header
        title="Rincian Tagihan {{ $tagihan->periode_label }}"
        subtitle="{{ $tagihan->pelanggan->nama }} &bull; {{ $tagihan->pelanggan->paket->nama_paket }} ({{ $tagihan->pelanggan->paket->kecepatan_label }})"
        :back-url="route('pelanggan.dashboard')"
        back-label="Kembali ke Portal Pelanggan"
    >
        <x-slot:actions>
            <x-status-badge :status="$tagihan->status_kode" :label="$tagihan->status_label" />
        </x-slot:actions>
    </x-page-header>

    {{-- Ringkasan Nominal --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card
            label="Jatuh Tempo"
            :value="$tagihan->jatuh_tempo->format('d/m/Y')"
        />
        <x-stat-card
            label="Total Tagihan"
            :value="'Rp' . number_format($tagihan->jumlah_tagihan, 0, ',', '.')"
        />
        <x-stat-card
            label="Total Terbayar"
            :value="'Rp' . number_format($tagihan->total_terbayar, 0, ',', '.')"
            :subtext="$tagihan->lebih_bayar > 0 ? 'Lebih bayar: Rp' . number_format($tagihan->lebih_bayar, 0, ',', '.') : null"
            tone="success"
        />
        <x-stat-card
            label="Sisa Tagihan"
            :value="'Rp' . number_format($tagihan->sisa_tagihan, 0, ',', '.')"
            :tone="$tagihan->sisa_tagihan > 0 ? 'danger' : 'default'"
        />
    </div>

    {{-- Riwayat Pembayaran Masuk --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Riwayat Pembayaran</h2>
            <p class="text-xs text-slate-500">Daftar pembayaran yang sudah tercatat untuk tagihan ini.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Tanggal Bayar</th>
                        <th class="px-5 py-3">Metode</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tagihan->pembayaranAktif as $bayar)
                        <tr class="hover:bg-slate-50/75 transition">
                            <td class="px-5 py-3.5 text-slate-900 whitespace-nowrap">{{ $bayar->tanggal_bayar->format('d/m/Y') }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                    {{ strtoupper($bayar->metode) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-900 tabular-nums whitespace-nowrap">
                                Rp{{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-slate-500">
                                Belum ada pembayaran yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
