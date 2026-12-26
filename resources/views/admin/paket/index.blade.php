<x-layouts.app title="Data Paket">
    <x-page-header
        title="Data Paket Internet"
        subtitle="Kelola daftar paket internet dan tarif standar bulanan."
    >
        <x-slot:actions>
            <x-button :href="route('admin.pelanggan.index')" variant="secondary" size="sm">
                Data Pelanggan
            </x-button>
            <x-button :href="route('admin.paket.create')" size="sm">
                + Tambah Paket
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Nama Paket</th>
                        <th class="px-5 py-3">Kecepatan</th>
                        <th class="px-5 py-3 text-right">Tarif Standar</th>
                        <th class="px-5 py-3 text-right">Jumlah Pelanggan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pakets as $paket)
                        <tr class="hover:bg-slate-50/75 transition">
                            <td class="px-5 py-3.5 font-medium text-slate-900">{{ $paket->nama_paket }}</td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $paket->kecepatan_mbps }} Mbps</td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-900 tabular-nums whitespace-nowrap">
                                Rp{{ number_format($paket->tarif_standar, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums whitespace-nowrap">
                                {{ $paket->pelanggan_count }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <x-button :href="route('admin.paket.edit', $paket)" variant="secondary" size="xs">
                                        Edit
                                    </x-button>
                                    <form action="{{ route('admin.paket.destroy', $paket) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus paket ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger-outline" size="xs">
                                            Hapus
                                        </x-button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">
                                Belum ada data paket.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
