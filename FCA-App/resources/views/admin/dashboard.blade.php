<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Dashboard Admin - FCA Net (Tes)</title></head>
<body>
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>Dashboard Admin FCA Net</h2>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit">Logout ({{ auth()->user()->nama }})</button>
        </form>
    </div>

    <nav style="margin-bottom: 16px;">
        <a href="{{ route('admin.pelanggan.index') }}">Pelanggan</a> |
        <a href="{{ route('admin.paket.index') }}">Paket</a> |
        <a href="{{ route('admin.tagihan.index') }}">Tagihan &amp; Bayar</a> |
        <a href="{{ route('admin.matriks.index') }}">Matriks Buku (Jan–Des)</a> |
        <a href="{{ route('admin.pengingat.index') }}">Pengingat WA</a> |
        <a href="{{ route('admin.laporan.index') }}">Laporan &amp; Unduh</a>
    </nav>

    <hr>
    <h3>Ringkasan Pelanggan</h3>
    <p>
        Total Pelanggan: <strong>{{ $totalPelanggan }}</strong>
        (Aktif: {{ $pelangganAktif }} | Nonaktif: {{ $pelangganNonaktif }}) |
        Siklus Tgl 5: {{ $siklus5 }} | Siklus Tgl 21: {{ $siklus21 }} |
        Jumlah Paket: {{ $totalPaket }}
    </p>

    <h3>Ringkasan Tagihan Bulan {{ $ringkasanTagihan['periode'] }}</h3>
    <p>
        Total Tagihan Periode Ini: <strong>Rp{{ number_format($ringkasanTagihan['total_nominal'], 0, ',', '.') }}</strong> |
        Terbayar: <strong>Rp{{ number_format($ringkasanTagihan['total_terbayar'], 0, ',', '.') }}</strong> |
        Sisa: <strong>Rp{{ number_format($ringkasanTagihan['total_sisa'], 0, ',', '.') }}</strong><br>
        Kas Masuk Bulan Ini (Semua Periode): <strong>Rp{{ number_format($kasMasukBulanIni, 0, ',', '.') }}</strong><br>
        Status: Lunas ({{ $ringkasanTagihan['lunas'] }}) | Kurang Bayar ({{ $ringkasanTagihan['kurang_bayar'] }}) |
        Menunggak ({{ $ringkasanTagihan['menunggak'] }}) | Belum Bayar ({{ $ringkasanTagihan['belum_bayar'] }})
    </p>

    <hr>
    <h3>Daftar Penunggak ({{ $totalPenunggakSemua }} Tagihan Menunggak)</h3>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Pelanggan</th>
                <th>Periode</th>
                <th>Jatuh Tempo</th>
                <th>Sisa Tagihan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarPenunggak as $t)
                <tr>
                    <td>{{ $t->pelanggan->nama }} ({{ $t->pelanggan->no_hp }})</td>
                    <td>{{ $t->periode_label }}</td>
                    <td>{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                    <td>Rp{{ number_format($t->sisa_tagihan, 0, ',', '.') }}</td>
                    <td><a href="{{ route('admin.tagihan.show', $t) }}">Detail / Bayar</a></td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada pelanggan yang menunggak.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>