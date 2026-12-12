<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Laporan Bulanan - FCA Net (Tes)</title></head>
<body>
    <a href="{{ route('admin.dashboard') }}">&larr; Dashboard</a>
    <h2>Laporan Bulanan ({{ $namaBulan }})</h2>

    <form method="GET" action="{{ route('admin.laporan.index') }}" style="margin-bottom: 12px;">
        <label>Pilih Bulan:</label>
        <input type="month" name="periode" value="{{ $periode }}">
        <button type="submit">Tampilkan</button>
    </form>

    <div style="margin-bottom: 16px;">
        <strong>Unduh Rekap Excel (CSV):</strong>
        <a href="{{ route('admin.laporan.export-matriks', ['tahun' => $tahun]) }}">Rekap Matriks {{ $tahun }}</a> |
        <a href="{{ route('admin.laporan.export-pendapatan', ['periode' => $periode]) }}">Laporan Pendapatan ({{ $periode }})</a> |
        <a href="{{ route('admin.laporan.export-tunggakan', ['periode' => $periode]) }}">Daftar Tunggakan ({{ $periode }})</a>
    </div>

    <h3>1. Pendapatan Masuk di Bulan {{ $namaBulan }}</h3>
    <p>
        Total Kas Masuk: <strong>Rp{{ number_format($pendapatan['total'], 0, ',', '.') }}</strong>
        ({{ $pendapatan['jumlah_transaksi'] }} transaksi) |
        Tunai: Rp{{ number_format($pendapatan['tunai'], 0, ',', '.') }} |
        Transfer: Rp{{ number_format($pendapatan['transfer'], 0, ',', '.') }}
    </p>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Tgl Bayar</th>
                <th>Pelanggan</th>
                <th>Untuk Periode</th>
                <th>Metode</th>
                <th>Nominal</th>
                <th>Pencatat</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pembayarans as $b)
                <tr>
                    <td>{{ $b->tanggal_bayar->format('d/m/Y') }}</td>
                    <td>{{ $b->tagihan->pelanggan->nama }}</td>
                    <td>{{ $b->tagihan->periode }}</td>
                    <td>{{ strtoupper($b->metode) }}</td>
                    <td>Rp{{ number_format($b->jumlah_bayar, 0, ',', '.') }}</td>
                    <td>{{ $b->pencatat->nama }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada pembayaran masuk di bulan ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <hr style="margin: 20px 0;">

    <h3>2. Rekap Penagihan &amp; Tunggakan Periode {{ $namaBulan }}</h3>
    <p>
        Total Tagihan: Rp{{ number_format($rekapTagihan['total_nominal'], 0, ',', '.') }} |
        Terbayar: Rp{{ number_format($rekapTagihan['total_terbayar'], 0, ',', '.') }} |
        Sisa Tunggakan: <strong>Rp{{ number_format($rekapTagihan['total_tunggakan'], 0, ',', '.') }}</strong>
    </p>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Pelanggan</th>
                <th>Jatuh Tempo</th>
                <th>Tagihan</th>
                <th>Terbayar</th>
                <th>Sisa</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($belumLunas as $t)
                <tr>
                    <td>{{ $t->pelanggan->nama }} ({{ $t->pelanggan->no_hp }})</td>
                    <td>{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                    <td>Rp{{ number_format($t->jumlah_tagihan, 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($t->total_terbayar, 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($t->sisa_tagihan, 0, ',', '.') }}</td>
                    <td><strong>{{ $t->status_label }}</strong></td>
                    <td><a href="{{ route('admin.tagihan.show', $t) }}">Detail / Bayar</a></td>
                </tr>
            @empty
                <tr><td colspan="7">Semua tagihan periode ini sudah lunas.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>