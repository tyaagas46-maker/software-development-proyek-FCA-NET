<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Edit Paket (Tes)</title></head>
<body>
    <h2>Edit Paket</h2>

    @if ($errors->any())
        <ul style="color: red;">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('admin.paket.update', $paket) }}" method="POST">
        @csrf
        @method('PUT')
        <div>
            <label>Nama Paket:</label><br>
            <input type="text" name="nama_paket" value="{{ old('nama_paket', $paket->nama_paket) }}" required>
        </div>
        <div>
            <label>Kecepatan (Mbps):</label><br>
            <input type="text" name="kecepatan_mbps" value="{{ old('kecepatan_mbps', $paket->kecepatan_mbps) }}" required>
        </div>
        <div>
            <label>Tarif Standar (Rp):</label><br>
            <input type="number" name="tarif_standar" value="{{ old('tarif_standar', $paket->tarif_standar) }}" min="1000" required>
        </div>
        <br>
        <button type="submit">Simpan</button>
        <a href="{{ route('admin.paket.index') }}">Batal</a>
    </form>
</body>
</html>
