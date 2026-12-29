<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $periodeIni = now()->format("Y-m");

        // 1. Statistik Pelanggan & Paket
        $totalPelanggan = Pelanggan::count();
        $pelangganAktif = Pelanggan::where("status", "aktif")->count();
        $pelangganNonaktif = $totalPelanggan - $pelangganAktif;
        $siklus5 = Pelanggan::where("status", "aktif")->where("siklus_tagihan", 5)->count();
        $siklus21 = Pelanggan::where("status", "aktif")->where("siklus_tagihan", 21)->count();
        $totalPaket = Paket::count();

        // 2. Ringkasan Tagihan Bulan Berjalan
        $tagihanBulanIni = Tagihan::where("periode", $periodeIni)
            ->withSum(
                ["pembayaran as total_terbayar_sum" => fn ($q) => $q->whereNull("dibatalkan_pada")],
                "jumlah_bayar"
            )
            ->get();

        $ringkasanTagihan = [
            "periode" => $periodeIni,
            "periode_label" => Carbon::parse($periodeIni . "-01")->locale("id")->translatedFormat("F Y"),
            "jumlah_tagihan" => $tagihanBulanIni->count(),
            "total_nominal" => $tagihanBulanIni->sum("jumlah_tagihan"),
            "total_terbayar" => $tagihanBulanIni->sum(fn ($t) => min($t->jumlah_tagihan, $t->total_terbayar)),
            "total_lebih_bayar" => $tagihanBulanIni->sum("lebih_bayar"),
            "total_sisa" => $tagihanBulanIni->sum("sisa_tagihan"),
            "lunas" => $tagihanBulanIni->where("status_kode", "lunas")->count(),
            "kurang_bayar" => $tagihanBulanIni->where("status_kode", "kurang_bayar")->count(),
            "menunggak" => $tagihanBulanIni->where("status_kode", "menunggak")->count(),
            "belum_bayar" => $tagihanBulanIni->where("status_kode", "belum_bayar")->count(),
        ];

        // 3. Total Uang Masuk di Bulan Berjalan (berdasarkan tanggal_bayar)
        $kasMasukBulanIni = (int) Pembayaran::whereNull("dibatalkan_pada")
            ->whereYear("tanggal_bayar", now()->year)
            ->whereMonth("tanggal_bayar", now()->month)
            ->sum("jumlah_bayar");

        // 4. Daftar Penunggak (semua periode yang statusnya menunggak, urut jatuh tempo terlama)
        $daftarPenunggak = Tagihan::with(["pelanggan.paket"])
            ->withSum(
                ["pembayaran as total_terbayar_sum" => fn ($q) => $q->whereNull("dibatalkan_pada")],
                "jumlah_bayar"
            )
            ->filterStatus("menunggak")
            ->orderBy("jatuh_tempo")
            ->limit(15)
            ->get();

        $totalPenunggakSemua = Tagihan::filterStatus("menunggak")->count();

        return view("admin.dashboard", compact(
            "totalPelanggan",
            "pelangganAktif",
            "pelangganNonaktif",
            "siklus5",
            "siklus21",
            "totalPaket",
            "ringkasanTagihan",
            "kasMasukBulanIni",
            "daftarPenunggak",
            "totalPenunggakSemua"
        ));
    }
}