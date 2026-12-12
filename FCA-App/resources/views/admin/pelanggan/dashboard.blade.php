<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Dashboard Pelanggan - FCA Net (Tes)</title></head>
<body>
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>Portal Pelanggan FCA Net</h2>
        <form action="{{ route("logout") }}" method="POST">
            @csrf
            <button type="submit">Logout</button>
        </form>
    </div>

    @if (session("success"))
        <p style="color: green;">{{ session("success") }}</p>
    @endif

    @if (! $pelanggan)
        <p style="color: red;">
            Akun Anda belum tertaut dengan data pelanggan FCA Net. Silakan hubungi pengelola.
        </p>
    @else
        {{-- Info Pelanggan & Paket --}}
        <div style="border: 1px solid #ccc; padding: 10px; margin-bottom: 16px;">
            <strong>{{ $pelanggan->nama }}</strong> ({{ $pelanggan->no_hp }})<br>
            Alamat: {{ $pelanggan->alamat }}<br>
            Paket: {{ $pelanggan->paket->nama_paket }} ({{ $pelanggan->paket->kecepatan_mbps }} Mbps) |
            Tarif Bulanan: Rp{{ number_format($pelanggan->tarif_aktif, 0, ",", ".") }} |
            Jatuh Tempo: Tiap tanggal {{ $pelanggan->siklus_tagihan }} |
            Status Layanan: <strong>{{ strtoupper($pelanggan->status) }}</strong>
        </div>

        {{-- Bagian 1: Tagihan Aktif --}}
        <h3>Tagihan Aktif Saat Ini</h3>
        @if ($tagihanAktif->isEmpty())
            <p style="color: green;">
                <strong>Semua tagihan Anda sudah Lunas!</strong>
                @if ($tagihanBulanIni)
                    (Tagihan {{ $tagihanBulanIni->periode_label }} telah terbayar).
                @endif
            </p>
        @else
            <p style="color: darkred;">
                Total Tagihan Belum Lunas: <strong>Rp{{ number_format($totalTagihanAktif, 0, ",", ".") }}</strong>
            </p>
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Jatuh Tempo</th>
                        <th>Tagihan</th>
                        <th>Terbayar</th>
                        <th>Sisa</th>
                        <th>Status</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tagihanAktif as $t)
                        <tr>
                            <td>{{ $t->periode_label }}</td>
                            <td>{{ $t->jatuh_tempo->format("d/m/Y") }}</td>
                            <td>Rp{{ number_format($t->jumlah_tagihan, 0, ",", ".") }}</td>
                            <td>Rp{{ number_format($t->total_terbayar, 0, ",", ".") }}</td>
                            <td><strong>Rp{{ number_format($t->sisa_tagihan, 0, ",", ".") }}</strong></td>
                            <td><strong>{{ $t->status_label }}</strong></td>
                            <td><a href="{{ route("pelanggan.tagihan.show", $t) }}">Rincian</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <hr style="margin: 20px 0;">

        {{-- Bagian 2: Riwayat Pembayaran 12 Bulan Terakhir --}}
        <h3>Riwayat Tagihan &amp; Pembayaran (12 Bulan Terakhir)</h3>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Jatuh Tempo</th>
                    <th>Nominal Tagihan</th>
                    <th>Terbayar</th>
                    <th>Status</th>
                    <th>Rincian Transaksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($riwayatTagihan as $t)
                    <tr>
                        <td><a href="{{ route("pelanggan.tagihan.show", $t) }}">{{ $t->periode_label }}</a></td>
                        <td>{{ $t->jatuh_tempo->format("d/m/Y") }}</td>
                        <td>Rp{{ number_format($t->jumlah_tagihan, 0, ",", ".") }}</td>
                        <td>Rp{{ number_format($t->total_terbayar, 0, ",", ".") }}</td>
                        <td><strong>{{ $t->status_label }}</strong></td>
                        <td>
                            @forelse ($t->pembayaranAktif as $bayar)
                                <div>
                                    {{ $bayar->tanggal_bayar->format("d/m/Y") }} -
                                    Rp{{ number_format($bayar->jumlah_bayar, 0, ",", ".") }}
                                    ({{ strtoupper($bayar->metode) }})
                                </div>
                            @empty
                                -
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada riwayat tagihan dalam 12 bulan terakhir.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</body>
</html>