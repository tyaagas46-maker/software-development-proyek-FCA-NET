<x-layouts.app title="Edit Paket">
    <x-page-header
        title="Edit Paket"
        subtitle="Perbarui informasi paket {{ $paket->nama_paket }}."
        :back-url="route('admin.paket.index')"
        back-label="Kembali ke Data Paket"
    />

    <div class="max-w-xl bg-white border border-slate-200 rounded-xl p-6 shadow-2xs">
        <form action="{{ route('admin.paket.update', $paket) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.paket._form', ['paket' => $paket])
        </form>
    </div>
</x-layouts.app>
