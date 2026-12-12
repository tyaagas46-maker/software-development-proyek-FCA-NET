<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Rincian Tagihan (Tes)</title></head>
<body>
    <a href="{{ route('pelanggan.dashboard') }}">&larr; Kembali ke Dashboard</a>
    <h2>Rincian Tagihan {{ $tagihan->periode_label }}</h2>

    <p>
        Pelanggan: {{ $tagihan->pelanggan->nama }} |
        Paket: {{ $tagihan->pelanggan->paket->nama_paket }} ({{ $tagihan->pelanggan->paket->kecepatan_mbps }} Mbps)<br>
        Jatuh Tempo: {{ $tagihan->jatuh_tempo->format('d/m/Y') }} |
        Status: <strong>{{ $tagihan->status_label }}</strong>
    </p>
    <p>
        Total Tagihan: Rp{{ number_format($tagihan->jumlah_tagihan, 0, ',', '.') }} |
        Total Terbayar: Rp{{ number_format($tagihan->total_terbayar, 0, ',', '.') }} |
        Sisa: <strong>Rp{{ number_format($tagihan->sisa_tagihan, 0, ',', '.') }}</strong>
    </p>

    <h3>Pembayaran Masuk</h3>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Tanggal Bayar</th>
                <th>Metode</th>
                <th>Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tagihan->pembayaranAktif as $bayar)
                <tr>
                    <td>{{ $bayar->tanggal_bayar->format('d/m/Y') }}</td>
                    <td>{{ strtoupper($bayar->metode) }}</td>
                    <td>Rp{{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Belum ada pembayaran yang masuk.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>