<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Data Paket (Tes)</title></head>
<body>
    <h2>Data Paket FCA Net</h2>
    <a href="{{ route('admin.paket.create') }}">+ Tambah Paket</a> |
    <a href="{{ route('admin.pelanggan.index') }}">Kembali ke Pelanggan</a>

    @if (session('success'))
        <p style="color: green;">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p style="color: red;">{{ session('error') }}</p>
    @endif

    <table border="1" cellpadding="6" cellspacing="0" style="margin-top: 12px;">
        <thead>
            <tr>
                <th>Nama Paket</th>
                <th>Kecepatan</th>
                <th>Tarif Standar</th>
                <th>Jumlah Pelanggan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pakets as $paket)
                <tr>
                    <td>{{ $paket->nama_paket }}</td>
                    <td>{{ $paket->kecepatan_mbps }} Mbps</td>
                    <td>Rp{{ number_format($paket->tarif_standar, 0, ',', '.') }}</td>
                    <td>{{ $paket->pelanggan_count }}</td>
                    <td>
                        <a href="{{ route('admin.paket.edit', $paket) }}">Edit</a>
                        <form action="{{ route('admin.paket.destroy', $paket) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus paket ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada data paket.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
