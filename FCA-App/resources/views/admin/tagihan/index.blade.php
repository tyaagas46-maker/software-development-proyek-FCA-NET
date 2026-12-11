<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Tagihan Bulanan (Tes)</title></head>
<body>
    <h2>Daftar Tagihan FCA Net</h2>

    @if (session('success'))
        <p style="color: green;">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <p style="color: red;">{{ $errors->first() }}</p>
    @endif

    {{-- Form Tombol Generate Manual --}}
    <form action="{{ route('admin.tagihan.generate') }}" method="POST" style="margin-bottom: 12px;">
        @csrf
        <label>Generate Tagihan Periode:</label>
        <input type="month" name="periode" value="{{ $periode ?: now()->format('Y-m') }}" required>
        <button type="submit">Generate Tagihan</button>
    </form>

    {{-- Filter Tagihan --}}
    <form method="GET" action="{{ route('admin.tagihan.index') }}" style="margin-bottom: 12px;">
        <input type="month" name="periode" value="{{ $periode }}">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / no HP">
        <select name="siklus_tagihan">
            <option value="">-- Semua Siklus --</option>
            <option value="5" @selected(request('siklus_tagihan') == '5')>Tgl 5</option>
            <option value="21" @selected(request('siklus_tagihan') == '21')>Tgl 21</option>
        </select>
        <select name="status">
            <option value="">-- Semua Status --</option>
            <option value="belum_bayar" @selected(request('status') === 'belum_bayar')>Belum Bayar</option>
            <option value="menunggak" @selected(request('status') === 'menunggak')>Menunggak</option>
            <option value="kurang_bayar" @selected(request('status') === 'kurang_bayar')>Kurang Bayar</option>
            <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
        </select>
        <button type="submit">Filter</button>
    </form>

    @if ($ringkasan)
        <p>
            <strong>Ringkasan ({{ $periode }}):</strong>
            Total Tagihan: Rp{{ number_format($ringkasan['total_nominal'], 0, ',', '.') }} |
            Terbayar: Rp{{ number_format($ringkasan['total_terbayar'], 0, ',', '.') }} |
            Lunas: {{ $ringkasan['lunas'] }} |
            Kurang Bayar: {{ $ringkasan['kurang_bayar'] }} |
            Menunggak: {{ $ringkasan['menunggak'] }} |
            Belum Bayar: {{ $ringkasan['belum_bayar'] }}
        </p>
    @endif

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Pelanggan</th>
                <th>Periode</th>
                <th>Jatuh Tempo</th>
                <th>Tagihan</th>
                <th>Terbayar</th>
                <th>Sisa</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tagihans as $t)
                <tr>
                    <td>{{ $t->pelanggan->nama }} ({{ $t->pelanggan->no_hp }})</td>
                    <td>{{ $t->periode }}</td>
                    <td>{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                    <td>Rp{{ number_format($t->jumlah_tagihan, 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($t->total_terbayar, 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($t->sisa_tagihan, 0, ',', '.') }}</td>
                    <td><strong>{{ $t->status_label }}</strong></td>
                    <td><a href="{{ route('admin.tagihan.show', $t) }}">Detail / Bayar</a></td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada tagihan pada filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $tagihans->links() }}
</body>
</html>