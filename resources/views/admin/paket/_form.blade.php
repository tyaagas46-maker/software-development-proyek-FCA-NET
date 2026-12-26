@php
    $paket ??= null;
@endphp

<div class="space-y-4">
    <x-form.input
        name="nama_paket"
        label="Nama Paket"
        type="text"
        :value="old('nama_paket', $paket?->nama_paket)"
        placeholder="Contoh: Paket Rumahan 20 Mbps"
        maxlength="100"
        required
        autofocus
    />

    <x-form.input
        name="kecepatan_mbps"
        label="Kecepatan (Mbps)"
        type="text"
        :value="old('kecepatan_mbps', $paket?->kecepatan_mbps)"
        placeholder="Contoh: 20 atau 20/25"
        maxlength="50"
        required
    />

    <x-form.input
        name="tarif_standar"
        label="Tarif Standar (Rp)"
        type="number"
        :value="old('tarif_standar', $paket?->tarif_standar)"
        placeholder="Contoh: 150000"
        min="1000"
        required
    />
</div>

<div class="pt-6 mt-6 border-t border-slate-100 flex items-center justify-end gap-3">
    <x-button :href="route('admin.paket.index')" variant="secondary">
        Batal
    </x-button>
    <x-button type="submit">
        Simpan
    </x-button>
</div>
