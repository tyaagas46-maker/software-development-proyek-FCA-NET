<x-layouts.app title="Edit Pelanggan">
    <x-page-header
        title="Edit Pelanggan"
        subtitle="Perbarui data pelanggan {{ $pelanggan->nama }}."
        :back-url="route('admin.pelanggan.index')"
        back-label="Kembali ke Data Pelanggan"
    />

    <div class="max-w-2xl space-y-6">
        <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-2xs">
            <form action="{{ route('admin.pelanggan.update', $pelanggan) }}" method="POST">
                @csrf
                @method('PUT')
                @include('admin.pelanggan._form', ['pelanggan' => $pelanggan])
            </form>
        </div>

        @if (! $pelanggan->id_user)
            <section class="bg-white border border-slate-200 rounded-xl p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-sm font-semibold text-slate-900">Aktivasi Akun Portal Pelanggan</h2>
                    @if ($pelanggan->kode_aktivasi)
                        <p class="text-xs text-slate-600">
                            Kode aktivasi saat ini:
                            <span class="ml-1 inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 font-mono text-sm font-semibold tracking-widest text-slate-900">{{ $pelanggan->kode_aktivasi }}</span>
                        </p>
                        <p class="text-xs text-slate-500">Berikan kode ini bersama nomor HP terdaftar agar pelanggan dapat mendaftar secara aman. Kode hangus otomatis setelah dipakai.</p>
                    @else
                        <p class="text-xs text-slate-500">Belum ada kode aktivasi untuk pelanggan ini. Buat kode sebelum pelanggan mendaftar akun portal.</p>
                    @endif
                </div>
                <form action="{{ route('admin.pelanggan.kode-aktivasi', $pelanggan) }}" method="POST" class="shrink-0">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="secondary" size="sm">
                        {{ $pelanggan->kode_aktivasi ? 'Acak Ulang Kode' : 'Buat Kode Aktivasi' }}
                    </x-button>
                </form>
            </section>
        @endif
    </div>
</x-layouts.app>
