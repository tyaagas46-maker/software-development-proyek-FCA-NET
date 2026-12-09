<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Detail Tagihan (Tes)</title></head>
<body>
    <a href="{{ route('admin.tagihan.index', ['periode' => $tagihan->periode]) }}">&larr; Kembali ke Daftar Tagihan</a>
    <h2>Tagihan {{ $tagihan->pelanggan->nama }} - Periode {{ $tagihan->periode }}</h2>

    @if (session('success'))
        <p style="color: green;">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p style="color: red;">{{ session('error') }}</p>
    @endif
    @if ($errors->any())
        <ul style="color: red;">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    @endif

    <p>
        Paket: {{ $tagihan->pelanggan->paket->nama_paket }} |
        Jatuh Tempo: {{ $tagihan->jatuh_tempo->format('d/m/Y') }} |
        Status: <strong>{{ $tagihan->status_label }}</strong>
    </p>
    <p>
        Jumlah Tagihan: Rp{{ number_format($tagihan->jumlah_tagihan, 0, ',', '.') }} |
        Total Terbayar: Rp{{ number_format($tagihan->total_terbayar, 0, ',', '.') }} |
        Sisa Tagihan: Rp{{ number_format($tagihan->sisa_tagihan, 0, ',', '.') }}
    </p>

    @if ($tagihan->sisa_tagihan > 0)
        <hr>
        <h3>Catat Pembayaran Baru</h3>
        <form action="{{ route('admin.pembayaran.store', $tagihan) }}" method="POST">
            @csrf
            <div>
                <label>Jumlah Bayar (Rp):</label><br>
                <input type="number" name="jumlah_bayar" value="{{ old('jumlah_bayar', $tagihan->sisa_tagihan) }}" min="1" max="{{ $tagihan->sisa_tagihan }}" required>
            </div>
            <div>
                <label>Metode:</label><br>
                <select name="metode" required>
                    <option value="tunai" @selected(old('metode') === 'tunai')>Tunai</option>
                    <option value="transfer" @selected(old('metode') === 'transfer')>Transfer</option>
                </select>
            </div>
            <div>
                <label>Tanggal Bayar:</label><br>
                <input type="date" name="tanggal_bayar" value="{{ old('tanggal_bayar', now()->toDateString()) }}" required>
            </div>
            <div>
                <label>Catatan (opsional):</label><br>
                <input type="text" name="catatan" value="{{ old('catatan') }}">
            </div>
            <br>
            <button type="submit">Simpan Pembayaran</button>
        </form>
    @endif

    <hr>
    <h3>Riwayat Pembayaran</h3>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nominal</th>
                <th>Metode</th>
                <th>Dicatat Oleh</th>
                <th>Catatan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tagihan->pembayaran as $bayar)
                <tr>
                    <td>{{ $bayar->tanggal_bayar->format('d/m/Y') }}</td>
                    <td>Rp{{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}</td>
                    <td>{{ strtoupper($bayar->metode) }}</td>
                    <td>{{ $bayar->pencatat->nama }}</td>
                    <td style="white-space: pre-line;">{{ $bayar->catatan ?? '-' }}</td>
                    <td>{{ $bayar->isDibatalkan() ? 'Dibatalkan (' . $bayar->dibatalkan_pada->format('d/m/Y H:i') . ')' : 'Sah' }}</td>
                    <td>
                        @if (! $bayar->isDibatalkan())
                            <form action="{{ route('admin.pembayaran.batal', $bayar) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="alasan_batal" placeholder="Alasan batal" required>
                                <button type="submit">Batalkan</button>
                            </form>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada pembayaran.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>