<x-layouts.app title="Pengingat Tagihan WhatsApp">
    <x-page-header
        title="Pengingat Tagihan WhatsApp"
        subtitle="Kirim pengingat tagihan lewat WhatsApp ke pelanggan yang belum lunas dan pantau riwayatnya."
    />

    {{-- Filter Bar --}}
    <section class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('admin.pengingat.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div>
                <label for="wa-periode" class="block text-xs font-medium text-slate-600 mb-1">Periode</label>
                <input
                    id="wa-periode"
                    type="month"
                    name="periode"
                    value="{{ $periode }}"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
            </div>

            <div>
                <label for="wa-search" class="block text-xs font-medium text-slate-600 mb-1">Pelanggan</label>
                <input
                    id="wa-search"
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Nama atau No. HP"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
            </div>

            <div>
                <label for="wa-siklus" class="block text-xs font-medium text-slate-600 mb-1">Siklus</label>
                <select
                    id="wa-siklus"
                    name="siklus_tagihan"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
                    <option value="">Semua Siklus</option>
                    <option value="5" @selected(request('siklus_tagihan') == '5')>Tanggal 5</option>
                    <option value="21" @selected(request('siklus_tagihan') == '21')>Tanggal 21</option>
                </select>
            </div>

            <div>
                <label for="wa-status" class="block text-xs font-medium text-slate-600 mb-1">Status Tagihan</label>
                <select
                    id="wa-status"
                    name="status"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
                    <option value="belum_lunas" @selected($statusTagihan === 'belum_lunas')>Semua Belum Lunas</option>
                    <option value="menunggak" @selected($statusTagihan === 'menunggak')>Menunggak</option>
                    <option value="kurang_bayar" @selected($statusTagihan === 'kurang_bayar')>Kurang Bayar</option>
                    <option value="belum_bayar" @selected($statusTagihan === 'belum_bayar')>Belum Bayar</option>
                </select>
            </div>

            <div>
                <label for="wa-log" class="block text-xs font-medium text-slate-600 mb-1">Status Pengingat</label>
                <select
                    id="wa-log"
                    name="status_pengingat"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
                    <option value="semua" @selected($statusPengingat === 'semua')>Semua Status</option>
                    <option value="belum_diingatkan" @selected($statusPengingat === 'belum_diingatkan')>Belum Diingatkan</option>
                    <option value="sudah_diingatkan" @selected($statusPengingat === 'sudah_diingatkan')>Sudah Diingatkan</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <x-button type="submit" size="sm" class="flex-1 sm:flex-initial">
                    Filter
                </x-button>
                <x-button :href="route('admin.pengingat.index')" variant="ghost" size="sm">
                    Reset
                </x-button>
            </div>
        </form>
    </section>

    {{-- Ringkasan --}}
    @if ($ringkasan)
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card
                label="Belum Lunas ({{ $ringkasan['periode_label'] }})"
                :value="$ringkasan['total_belum_lunas']"
            />
            <x-stat-card
                label="Belum Diingatkan"
                :value="$ringkasan['belum_diingatkan']"
                tone="warning"
            />
            <x-stat-card
                label="Sudah Diingatkan"
                :value="$ringkasan['sudah_diingatkan']"
                tone="success"
            />
        </section>
    @endif

    {{-- Table --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Pelanggan</th>
                        <th class="px-5 py-3">Periode &amp; Jatuh Tempo</th>
                        <th class="px-5 py-3 text-right">Sisa Tagihan</th>
                        <th class="px-5 py-3">Status Tagihan</th>
                        <th class="px-5 py-3">Riwayat Pengingat</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tagihans as $t)
                        @php $terakhir = $t->pengingat->first(); @endphp
                        <tr class="hover:bg-slate-50/75 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $t->pelanggan->nama }}</p>
                                <p class="text-xs text-slate-500 tabular-nums">{{ $t->pelanggan->no_hp ?: 'No. HP belum ada' }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="text-slate-900">{{ $t->periode_label }}</p>
                                <p class="text-xs text-slate-500">Jatuh tempo: {{ $t->jatuh_tempo->format('d/m/Y') }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                Rp{{ number_format($t->sisa_tagihan, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$t->status_kode" :label="$t->status_label" />
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                @if ($terakhir)
                                    <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 font-medium text-emerald-700">
                                        Sudah ({{ $t->pengingat_count }}x)
                                    </span>
                                    <p class="text-slate-500 mt-1">
                                        Terakhir: {{ $terakhir->tanggal_kirim->format('d/m/Y H:i') }} ({{ $terakhir->admin->nama }})
                                    </p>
                                @else
                                    <span class="text-slate-400">Belum pernah diingatkan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if (filled($t->pelanggan->no_hp))
                                    <form action="{{ route('admin.pengingat.kirim', $t) }}" method="POST" data-wa-reminder-form class="inline">
                                        @csrf
                                        <x-button
                                            type="submit"
                                            :variant="$terakhir ? 'secondary' : 'success'"
                                            size="xs"
                                        >
                                            {{ $terakhir ? 'Kirim Ulang WA' : 'Kirim Pengingat WA' }}
                                        </x-button>
                                    </form>
                                @else
                                    <x-button :href="route('admin.pelanggan.edit', $t->pelanggan)" variant="secondary" size="xs" title="Lengkapi nomor HP pelanggan terlebih dahulu">
                                        No. HP Kosong
                                    </x-button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">
                                Tidak ada tagihan yang perlu diingatkan.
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
