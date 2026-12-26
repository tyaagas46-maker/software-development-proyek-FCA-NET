<x-layouts.app title="Tambah Paket">
    <x-page-header
        title="Tambah Paket"
        subtitle="Tambahkan paket layanan internet baru."
        :back-url="route('admin.paket.index')"
        back-label="Kembali ke Data Paket"
    />

    <div class="max-w-xl bg-white border border-slate-200 rounded-xl p-6 shadow-2xs">
        <form action="{{ route('admin.paket.store') }}" method="POST">
            @csrf
            @include('admin.paket._form')
        </form>
    </div>
</x-layouts.app>
