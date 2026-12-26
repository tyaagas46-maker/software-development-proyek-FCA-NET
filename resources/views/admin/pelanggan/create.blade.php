<x-layouts.app title="Tambah Pelanggan">
    <x-page-header
        title="Tambah Pelanggan"
        subtitle="Tambahkan data pelanggan baru beserta paket dan siklus tagihannya."
        :back-url="route('admin.pelanggan.index')"
        back-label="Kembali ke Data Pelanggan"
    />

    <div class="max-w-2xl bg-white border border-slate-200 rounded-xl p-6 shadow-2xs">
        <form action="{{ route('admin.pelanggan.store') }}" method="POST">
            @csrf
            @include('admin.pelanggan._form')
        </form>
    </div>
</x-layouts.app>
