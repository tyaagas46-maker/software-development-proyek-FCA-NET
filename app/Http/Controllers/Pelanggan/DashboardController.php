<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Tagihan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $pelanggan = $request->user()
            ->pelanggan()
            ->with('paket')
            ->first();

        if (! $pelanggan) {
            return view('pelanggan.dashboard', [
                'pelanggan' => null,
                'tagihanAktif' => collect(),
                'totalTagihanAktif' => 0,
                'riwayatTagihan' => collect(),
                'tagihanBulanIni' => null,
            ]);
        }

        // 1. Tagihan aktif: semua tagihan pelanggan ini yang belum lunas (menunggak / kurang bayar / belum bayar)
        $tagihanAktif = Tagihan::where('id_pelanggan', $pelanggan->id)
            ->filterStatus('belum_lunas')
            ->with([
                'pembayaranAktif' => fn ($q) => $q->orderByDesc('tanggal_bayar')->orderByDesc('id'),
            ])
            ->withSum(
                ['pembayaran as total_terbayar_sum' => fn ($q) => $q->whereNull('dibatalkan_pada')],
                'jumlah_bayar'
            )
            ->orderBy('periode')
            ->get();

        $totalTagihanAktif = $tagihanAktif->sum('sisa_tagihan');

        // 2. Riwayat tagihan & pembayaran selama 12 bulan terakhir (inklusif bulan berjalan)
        $mulaiPeriode = now()->startOfMonth()->subMonths(11)->format('Y-m');
        $akhirPeriode = now()->format('Y-m');

        $riwayatTagihan = Tagihan::where('id_pelanggan', $pelanggan->id)
            ->whereBetween('periode', [$mulaiPeriode, $akhirPeriode])
            ->with([
                'pembayaranAktif' => fn ($q) => $q->orderByDesc('tanggal_bayar')->orderByDesc('id'),
            ])
            ->withSum(
                ['pembayaran as total_terbayar_sum' => fn ($q) => $q->whereNull('dibatalkan_pada')],
                'jumlah_bayar'
            )
            ->orderByDesc('periode')
            ->get();

        $tagihanBulanIni = $riwayatTagihan->firstWhere('periode', $akhirPeriode);

        return view('pelanggan.dashboard', compact(
            'pelanggan',
            'tagihanAktif',
            'totalTagihanAktif',
            'riwayatTagihan',
            'tagihanBulanIni'
        ));
    }

    /**
     * Halaman rincian satu tagihan milik pelanggan (opsional untuk tampilan struk/detail).
     */
    public function show(Request $request, Tagihan $tagihan): View
    {
        $pelanggan = $request->user()->pelanggan;

        // Cegah pelanggan mengintip tagihan milik pelanggan lain lewat URL
        if (! $pelanggan || $tagihan->id_pelanggan !== $pelanggan->id) {
            abort(403, 'Anda tidak memiliki akses ke tagihan ini.');
        }

        $tagihan->load([
            'pelanggan.paket',
            'pembayaranAktif' => fn ($q) => $q->orderByDesc('tanggal_bayar')->orderByDesc('id'),
        ]);

        return view('pelanggan.tagihan-show', compact('tagihan'));
    }
}