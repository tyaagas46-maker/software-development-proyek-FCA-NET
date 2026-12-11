<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pengingat WhatsApp (Tes)</title></head>
<body>
    <h2>Pengingat Tagihan WhatsApp</h2>

    @if (session('error'))
        <p style="color: red;">{{ session('error') }}</p>
    @endif

    <form method="GET" action="{{ route('admin.pengingat.index') }}" style="margin-bottom: 12px;">
        <input type="month" name="periode" value="{{ $periode }}">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / no HP">
        <select name="siklus_tagihan">
            <option value="">-- Semua Siklus --</option>
            <option value="5" @selected(request('siklus_tagihan') == '5')>Tgl 5</option>
            <option value="21" @selected(request('siklus_tagihan') == '21')>Tgl 21</option>
        </select>
        <select name="status">
            <option value="belum_lunas" @selected($statusTagihan === 'belum_lunas')>Semua Belum Lunas</option>
            <option value="menunggak" @selected($statusTagihan === 'menunggak')>Menunggak</option>
            <option value="kurang_bayar" @selected($statusTagihan === 'kurang_bayar')>Kurang Bayar</option>
            <option value="belum_bayar" @selected($statusTagihan === 'belum_bayar')>Belum Bayar</option>
        </select>
        <select name="status_pengingat">
            <option value="semua" @selected($statusPengingat === 'semua')>Semua Log Pengingat</option>
            <option value="belum_diingatkan" @selected($statusPengingat === 'belum_diingatkan')>Belum Diingatkan</option>
            <option value="sudah_diingatkan" @selected($statusPengingat === 'sudah_diingatkan')>Sudah Diingatkan</option>
        </select>
        <button type="submit">Filter</button>
    </form>

    @if ($ringkasan)
        <p>
            Belum Lunas ({{ $periode }}): <strong>{{ $ringkasan['total_belum_lunas'] }}</strong> |
            Belum Diingatkan: <strong>{{ $ringkasan['belum_diingatkan'] }}</strong> |
            Sudah Diingatkan: <strong>{{ $ringkasan['sudah_diingatkan'] }}</strong>
        </p>
    @endif

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Pelanggan</th>
                <th>Periode & Jatuh Tempo</th>
                <th>Sisa Tagihan</th>
                <th>Status Tagihan</th>
                <th>Riwayat Pengingat</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tagihans as $t)
                @php $terakhir = $t->pengingat->first(); @endphp
                <tr>
                    <td>{{ $t->pelanggan->nama }}<br><small>{{ $t->pelanggan->no_hp }}</small></td>
                    <td>{{ $t->periode }} (JT: {{ $t->jatuh_tempo->format('d/m/Y') }})</td>
                    <td>Rp{{ number_format($t->sisa_tagihan, 0, ',', '.') }}</td>
                    <td><strong>{{ $t->status_label }}</strong></td>
                    <td>
                        @if ($terakhir)
                            Sudah ({{ $t->pengingat_count }}x)<br>
                            <small>Terakhir: {{ $terakhir->tanggal_kirim->format('d/m/Y H:i') }} ({{ $terakhir->admin->nama }})</small>
                        @else
                            Belum pernah diingatkan
                        @endif
                    </td>
                    <td>
                        {{-- target="_blank" membuka WhatsApp di tab baru sambil mencatat log di DB --}}
                        <form action="{{ route('admin.pengingat.kirim', $t) }}" method="POST" target="_blank" onsubmit="setTimeout(() => window.location.reload(), 800)">
                            @csrf
                            <button type="submit">
                                {{ $terakhir ? 'Kirim Ulang WA' : 'Kirim Pengingat WA' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada tagihan yang perlu diingatkan.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $tagihans->links() }}
</body>
</html>