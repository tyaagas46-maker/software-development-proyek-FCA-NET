<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Matriks Rekap Pembayaran (Tes)</title>
    <style>
        table { border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #999; padding: 6px; text-align: center; white-space: nowrap; }
        td.nama { text-align: left; }
        .lunas { background: #d1fae5; }
        .kurang_bayar { background: #fef3c7; }
        .menunggak { background: #fee2e2; }
        .belum_bayar { background: #f3f4f6; }
        a.sel-link { text-decoration: none; color: inherit; display: block; }
    </style>
</head>
<body>
    <h2>Matriks Pembayaran Pelanggan &times; Bulan ({{ $tahun }})</h2>

    <form method="GET" action="{{ route('admin.matriks.index') }}" style="margin-bottom: 12px;">
        <select name="tahun">
            @foreach ($daftarTahun as $th)
                <option value="{{ $th }}" @selected($tahun === $th)>{{ $th }}</option>
            @endforeach
        </select>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / no HP">
        <select name="siklus_tagihan">
            <option value="">-- Semua Siklus --</option>
            <option value="5" @selected(request('siklus_tagihan') == '5')>Tgl 5</option>
            <option value="21" @selected(request('siklus_tagihan') == '21')>Tgl 21</option>
        </select>
        <select name="status">
            <option value="">-- Semua Status Pelanggan --</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
        </select>
        <button type="submit">Tampilkan</button>
    </form>

    <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Nama Pelanggan</th>
                    <th>Siklus</th>
                    <th>Tarif</th>
                    @foreach ($daftarBulan as $namaBulan)
                        <th>{{ $namaBulan }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($pelanggans as $p)
                    <tr>
                        <td class="nama">
                            <strong>{{ $p->nama }}</strong><br>
                            <small>{{ $p->no_hp }} | {{ $p->paket->kecepatan_mbps }} Mbps</small>
                        </td>
                        <td>Tgl {{ $p->siklus_tagihan }}</td>
                        <td>{{ number_format($p->tarif_aktif / 1000, 0) }}rb</td>

                        @foreach ($daftarBulan as $angkaBulan => $namaBulan)
                            @php
                                $periodeSel = sprintf('%04d-%02d', $tahun, $angkaBulan);
                                $tagihanSel = $matriksTagihan->get($p->id)?->get($periodeSel);
                            @endphp

                            @if ($tagihanSel)
                                @php
                                    $metodeList = $tagihanSel->pembayaranAktif->pluck('metode')->unique();
                                    $labelMetode = match (true) {
                                        $metodeList->count() > 1 => 'Tunai+TF',
                                        $metodeList->first() === 'transfer' => 'TF',
                                        $metodeList->first() === 'tunai' => 'Tunai',
                                        default => '',
                                    };
                                @endphp
                                <td class="{{ $tagihanSel->status_kode }}">
                                    <a class="sel-link" href="{{ route('admin.tagihan.show', $tagihanSel) }}" title="Klik untuk detail/bayar">
                                        @if ($tagihanSel->status_kode === 'lunas')
                                            &#10003; {{ number_format($tagihanSel->total_terbayar / 1000, 0) }}rb
                                            @if ($labelMetode)
                                                <br><small>({{ $labelMetode }})</small>
                                            @endif
                                        @elseif ($tagihanSel->status_kode === 'kurang_bayar')
                                            Kurang {{ number_format($tagihanSel->sisa_tagihan / 1000, 0) }}rb
                                            <br><small>({{ $labelMetode }})</small>
                                        @elseif ($tagihanSel->status_kode === 'menunggak')
                                            Nunggak
                                        @else
                                            Belum
                                        @endif
                                    </a>
                                </td>
                            @else
                                <td>-</td>
                            @endif
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="15">Tidak ada data pelanggan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <br>
    {{ $pelanggans->links() }}
</body>
</html>