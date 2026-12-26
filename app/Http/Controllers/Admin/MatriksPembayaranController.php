<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\Tagihan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MatriksPembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->query('tahun', now()->year);
        if ($tahun < 2020 || $tahun > 2100) {
            $tahun = now()->year;
        }

        $query = Pelanggan::with('paket');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        if ($siklus = $request->query('siklus_tagihan')) {
            $query->where('siklus_tagihan', (int) $siklus);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $pelanggans = $query->orderBy('siklus_tagihan')
            ->orderBy('nama')
            ->paginate(50)
            ->withQueryString();

        // Ambil seluruh tagihan pada tahun terpilih hanya untuk pelanggan di halaman ini (hemat query)
        $pelangganIds = $pelanggans->pluck('id');

        $matriksTagihan = Tagihan::whereIn('id_pelanggan', $pelangganIds)
            ->where('periode', 'like', "{$tahun}-%")
            ->with(['pembayaranAktif:id,id_tagihan,metode'])
            ->withSum(
                ['pembayaran as total_terbayar_sum' => fn ($q) => $q->whereNull('dibatalkan_pada')],
                'jumlah_bayar'
            )
            ->get()
            ->groupBy('id_pelanggan')
            ->map(fn ($items) => $items->keyBy('periode'));

        $daftarBulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $daftarTahun = range(2025, now()->year + 1);

        return view('admin.matriks.index', compact(
            'pelanggans',
            'matriksTagihan',
            'daftarBulan',
            'daftarTahun',
            'tahun'
        ));
    }
}