<x-layouts.app title="Detail Tagihan {{ $tagihan->pelanggan->nama }}">
    <x-page-header
        title="Tagihan {{ $tagihan->pelanggan->nama }}"
        subtitle="Periode {{ $tagihan->periode_label }} ({{ $tagihan->periode }}) &bull; Paket {{ $tagihan->pelanggan->paket->nama_paket }} ({{ $tagihan->pelanggan->paket->kecepatan_mbps }} Mbps)"
        :back-url="route('admin.tagihan.index', ['periode' => $tagihan->periode])"
        back-label="Kembali ke Daftar Tagihan"
    >
        <x-slot:actions>
            <x-status-badge :status="$tagihan->status_kode" :label="$tagihan->status_label" />
            @if ($tagihan->sisa_tagihan > 0)
                <form action="{{ route('admin.pengingat.kirim', $tagihan) }}" method="POST" target="_blank" onsubmit="setTimeout(() => window.location.reload(), 800)">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">
                        Kirim Pengingat WA
                    </x-button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Ringkasan Tagihan --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card
            label="Jatuh Tempo"
            :value="$tagihan->jatuh_tempo->format('d/m/Y')"
            :subtext="'No. HP: ' . $tagihan->pelanggan->no_hp"
        />
        <x-stat-card
            label="Jumlah Tagihan"
            :value="'Rp' . number_format($tagihan->jumlah_tagihan, 0, ',', '.')"
        />
        <x-stat-card
            label="Total Terbayar"
            :value="'Rp' . number_format($tagihan->total_terbayar, 0, ',', '.')"
            tone="success"
        />
        <x-stat-card
            label="Sisa Tagihan"
            :value="'Rp' . number_format($tagihan->sisa_tagihan, 0, ',', '.')"
            :tone="$tagihan->sisa_tagihan > 0 ? 'danger' : 'default'"
        />
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Form Catat Pembayaran Baru --}}
        @if ($tagihan->sisa_tagihan > 0)
            <section class="lg:col-span-4 bg-white border border-slate-200 rounded-xl p-5 sm:p-6 shadow-2xs space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Catat Pembayaran Baru</h2>
                    <p class="text-xs text-slate-500">Maksimal Rp{{ number_format($tagihan->sisa_tagihan, 0, ',', '.') }}.</p>
                </div>

                <form action="{{ route('admin.pembayaran.store', $tagihan) }}" method="POST" class="space-y-4">
                    @csrf

                    <x-form.input
                        name="jumlah_bayar"
                        label="Jumlah Bayar (Rp)"
                        type="number"
                        :value="old('jumlah_bayar', $tagihan->sisa_tagihan)"
                        min="1"
                        max="{{ $tagihan->sisa_tagihan }}"
                        required
                    />

                    <x-form.select name="metode" label="Metode Pembayaran" required>
                        <option value="tunai" @selected(old('metode') === 'tunai')>Tunai</option>
                        <option value="transfer" @selected(old('metode') === 'transfer')>Transfer</option>
                    </x-form.select>

                    <x-form.input
                        name="tanggal_bayar"
                        label="Tanggal Bayar"
                        type="date"
                        :value="old('tanggal_bayar', now()->toDateString())"
                        max="{{ now()->toDateString() }}"
                        required
                    />

                    <x-form.input
                        name="catatan"
                        label="Catatan (Opsional)"
                        type="text"
                        :value="old('catatan')"
                        placeholder="Contoh: Titip Pak RT atau nama pengirim"
                        maxlength="500"
                    />

                    <x-button type="submit" class="w-full">
                        Simpan Pembayaran
                    </x-button>
                </form>
            </section>
        @endif

        {{-- Riwayat Pembayaran & Pengingat --}}
        <div class="{{ $tagihan->sisa_tagihan > 0 ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-6">
            <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="text-base font-semibold text-slate-900">Riwayat Pembayaran</h2>
                    <p class="text-xs text-slate-500">Pembayaran yang dibatalkan tetap tercatat sebagai riwayat, tetapi tidak dihitung dalam total terbayar.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="px-4 py-3">Metode</th>
                                <th class="px-4 py-3">Pencatat</th>
                                <th class="px-4 py-3">Catatan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($tagihan->pembayaran as $bayar)
                                <tr class="{{ $bayar->isDibatalkan() ? 'bg-slate-50/75 text-slate-500' : 'hover:bg-slate-50/75 transition' }}">
                                    <td class="px-4 py-3.5 whitespace-nowrap">{{ $bayar->tanggal_bayar->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3.5 text-right font-medium tabular-nums whitespace-nowrap {{ $bayar->isDibatalkan() ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                        Rp{{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                            {{ strtoupper($bayar->metode) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">{{ $bayar->pencatat->nama }}</td>
                                    <td class="px-4 py-3.5 text-xs whitespace-pre-line max-w-xs">{{ $bayar->catatan ?? '-' }}</td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if ($bayar->isDibatalkan())
                                            <x-status-badge status="dibatalkan" />
                                            <span class="block text-[11px] text-slate-400 mt-1">{{ $bayar->dibatalkan_pada->format('d/m/Y H:i') }}</span>
                                        @else
                                            <x-status-badge status="sah" />
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if (! $bayar->isDibatalkan())
                                            <form action="{{ route('admin.pembayaran.batal', $bayar) }}" method="POST" class="flex items-center gap-1.5">
                                                @csrf
                                                @method('PATCH')
                                                <input
                                                    type="text"
                                                    name="alasan_batal"
                                                    placeholder="Alasan pembatalan"
                                                    minlength="3"
                                                    maxlength="300"
                                                    required
                                                    class="w-36 rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-900 placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20"
                                                >
                                                <x-button type="submit" variant="danger-outline" size="xs">
                                                    Batalkan
                                                </x-button>
                                            </form>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-slate-500">
                                        Belum ada pembayaran yang tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Riwayat Pengingat WhatsApp --}}
            <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="text-base font-semibold text-slate-900">Riwayat Pengingat WhatsApp</h2>
                    <p class="text-xs text-slate-500">Catatan pengiriman pesan pengingat tagihan ini.</p>
                </div>

                @if ($tagihan->pengingat->isEmpty())
                    <p class="px-5 py-6 text-sm text-slate-500">Belum ada pengingat yang dikirim untuk tagihan ini.</p>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($tagihan->pengingat as $log)
                            <li class="px-5 py-3 flex items-center justify-between gap-4">
                                <span class="text-slate-700">Dikirim oleh <strong class="font-medium text-slate-900">{{ $log->admin->nama }}</strong></span>
                                <span class="text-xs text-slate-500 tabular-nums">{{ $log->tanggal_kirim->format('d/m/Y H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
