<x-layouts.app title="Data Pelanggan">
    <x-page-header
        title="Data Pelanggan"
        subtitle="Kelola data pelanggan, paket internet, siklus tagihan, dan status langganan."
    >
        <x-slot:actions>
            <x-button :href="route('admin.paket.index')" variant="secondary" size="sm">
                Kelola Paket
            </x-button>
            <x-button :href="route('admin.pelanggan.create')" size="sm">
                + Tambah Pelanggan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter Bar --}}
    <section class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('admin.pelanggan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label for="filter-search" class="block text-xs font-medium text-slate-600 mb-1">Pencarian</label>
                <input
                    id="filter-search"
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Nama, No. HP, atau alamat"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
            </div>

            <div>
                <label for="filter-paket" class="block text-xs font-medium text-slate-600 mb-1">Paket</label>
                <select
                    id="filter-paket"
                    name="id_paket"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                >
                    <option value="">Semua Paket</option>
                    @foreach ($pakets as $paket)
                        <option value="{{ $paket->id }}" @selected(request('id_paket') == $paket->id)>
                            {{ $paket->nama_paket }} ({{ $paket->kecepatan_label }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-siklus" class="block text-xs font-medium text-slate-600 mb-1">Siklus Tagihan</label>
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
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <x-button type="submit" size="sm" class="flex-1 sm:flex-initial">
                    Filter
                </x-button>
                @if (request()->hasAny(['search', 'status', 'siklus_tagihan', 'id_paket']) && (request('search') || request('status') || request('siklus_tagihan') || request('id_paket')))
                    <x-button :href="route('admin.pelanggan.index')" variant="ghost" size="sm">
                        Reset
                    </x-button>
                @endif
            </div>
        </form>
    </section>

    {{-- Table --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Pelanggan</th>
                        <th class="px-5 py-3">No. HP</th>
                        <th class="px-5 py-3">Paket</th>
                        <th class="px-5 py-3 text-right">Tarif Aktif</th>
                        <th class="px-5 py-3">Siklus</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Akun Portal</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pelanggans as $p)
                        <tr class="hover:bg-slate-50/75 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $p->nama }}</p>
                                <p class="text-xs text-slate-500 line-clamp-1">{{ $p->alamat }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap tabular-nums">
                                @if ($p->no_hp)
                                    {{ $p->no_hp }}
                                @else
                                    <span class="text-slate-400 italic">Belum ada</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap">
                                {{ $p->paket->nama_paket }}
                                <span class="text-xs text-slate-500">({{ $p->paket->kecepatan_label }})</span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-900 tabular-nums whitespace-nowrap">
                                Rp{{ number_format($p->tarif_aktif, 0, ',', '.') }}
                                @if ($p->tarif_khusus)
                                    <span class="block text-[11px] font-normal text-brand">Tarif khusus</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">Tgl {{ $p->siklus_tagihan }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$p->status" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                @if ($p->id_user)
                                    <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 font-medium text-blue-700">Terdaftar</span>
                                @else
                                    <span class="text-slate-400">Belum Daftar</span>
                                    @if ($p->isAktif() && $p->no_hp && $p->kode_aktivasi)
                                        <span class="block text-[11px] font-mono text-slate-600 mt-0.5">Kode: {{ $p->kode_aktivasi }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <x-button :href="route('admin.pelanggan.edit', $p)" variant="secondary" size="xs">
                                        Edit
                                    </x-button>
                                    <form
                                        action="{{ route('admin.pelanggan.toggle-status', $p) }}"
                                        method="POST"
                                        class="inline"
                                        onsubmit="return confirm({{ json_encode($p->isAktif() ? 'Nonaktifkan pelanggan ' . $p->nama . '? Pelanggan tidak akan dibuatkan tagihan baru.' : 'Aktifkan kembali pelanggan ' . $p->nama . '?') }})"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <x-button
                                            type="submit"
                                            :variant="$p->isAktif() ? 'danger-outline' : 'secondary'"
                                            size="xs"
                                        >
                                            {{ $p->isAktif() ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </x-button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-slate-500">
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
