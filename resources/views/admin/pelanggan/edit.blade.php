<x-layouts.app title="Edit Pelanggan">
    <x-page-header
        title="Edit Pelanggan"
        subtitle="Perbarui data pelanggan {{ $pelanggan->nama }}."
        :back-url="route('admin.pelanggan.index')"
        back-label="Kembali ke Data Pelanggan"
    />

    <div class="max-w-2xl bg-white border border-slate-200 rounded-xl p-6 shadow-2xs">
        <form action="{{ route('admin.pelanggan.update', $pelanggan) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.pelanggan._form', ['pelanggan' => $pelanggan])
        </form>
    </div>
</x-layouts.app>
