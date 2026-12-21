<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $periode = $this->parsePeriode($request->query("periode"));
        [$tahun, $bulan] = array_map("intval", explode("-", $periode));

        // 1. Pendapatan Masuk (berdasarkan tanggal_bayar pada bulan & tahun terpilih)
        $pembayarans = Pembayaran::with(["tagihan.pelanggan.paket", "pencatat"])
            ->whereNull("dibatalkan_pada")
            ->whereYear("tanggal_bayar", $tahun)
            ->whereMonth("tanggal_bayar", $bulan)
            ->orderByDesc("tanggal_bayar")
            ->orderByDesc("id")
            ->get();

        $pendapatan = [
            "total" => $pembayarans->sum("jumlah_bayar"),
            "tunai" => $pembayarans->where("metode", "tunai")->sum("jumlah_bayar"),
            "transfer" => $pembayarans->where("metode", "transfer")->sum("jumlah_bayar"),
            "jumlah_transaksi" => $pembayarans->count(),
        ];

        // 2. Rekap Penagihan & Tunggakan untuk periode tagihan terpilih
        $tagihanPeriode = Tagihan::with(["pelanggan.paket"])
            ->withSum(
                ["pembayaran as total_terbayar_sum" => fn ($q) => $q->whereNull("dibatalkan_pada")],
                "jumlah_bayar"
            )
            ->where("periode", $periode)
            ->orderBy("jatuh_tempo")
            ->orderBy("id_pelanggan")
            ->get();

        $belumLunas = $tagihanPeriode
            ->filter(fn ($t) => $t->status_kode !== "lunas")
            ->values();

        $rekapTagihan = [
            "jumlah_tagihan" => $tagihanPeriode->count(),
            "total_nominal" => $tagihanPeriode->sum("jumlah_tagihan"),
            "total_terbayar" => $tagihanPeriode->sum(fn ($t) => min($t->jumlah_tagihan, $t->total_terbayar)),
            "total_tunggakan" => $belumLunas->sum("sisa_tagihan"),
            "lunas" => $tagihanPeriode->where("status_kode", "lunas")->count(),
            "kurang_bayar" => $tagihanPeriode->where("status_kode", "kurang_bayar")->count(),
            "menunggak" => $tagihanPeriode->where("status_kode", "menunggak")->count(),
            "belum_bayar" => $tagihanPeriode->where("status_kode", "belum_bayar")->count(),
        ];

        $namaBulan = Carbon::parse($periode . "-01")
            ->locale("id")
            ->translatedFormat("F Y");

        return view("admin.laporan.index", compact(
            "periode",
            "namaBulan",
            "tahun",
            "pembayarans",
            "pendapatan",
            "belumLunas",
            "rekapTagihan"
        ));
    }

    public function exportMatriks(Request $request): StreamedResponse
    {
        $tahun = (int) $request->query("tahun", now()->year);
        if ($tahun < 2020 || $tahun > 2100) {
            $tahun = now()->year;
        }

        $pelanggans = Pelanggan::with("paket")
            ->orderBy("siklus_tagihan")
            ->orderBy("nama")
            ->get();

        $matriksTagihan = Tagihan::where("periode", "like", "{$tahun}-%")
            ->with(["pembayaranAktif:id,id_tagihan,metode"])
            ->withSum(
                ["pembayaran as total_terbayar_sum" => fn ($q) => $q->whereNull("dibatalkan_pada")],
                "jumlah_bayar"
            )
            ->get()
            ->groupBy("id_pelanggan")
            ->map(fn ($items) => $items->keyBy("periode"));

        $namaFile = "rekap-matriks-fca-net-{$tahun}.csv";

        return response()->streamDownload(function () use ($pelanggans, $matriksTagihan, $tahun) {
            $out = fopen("php://output", "w");
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM agar Excel membaca rapi

            fputcsv($out, [
                "No", "Nama Pelanggan", "No. HP", "Alamat", "Paket", "Siklus", "Tarif Aktif",
                "Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des",
                "Total Terbayar Setahun",
            ]);

            $no = 1;
            foreach ($pelanggans as $p) {
                $row = [
                    $no++,
                    $p->nama,
                    $p->no_hp,
                    $p->alamat,
                    $p->paket->nama_paket . " (" . $p->paket->kecepatan_mbps . " Mbps)",
                    "Tgl " . $p->siklus_tagihan,
                    $p->tarif_aktif,
                ];

                $totalSetahun = 0;
                for ($bulan = 1; $bulan <= 12; $bulan++) {
                    $periodeSel = sprintf("%04d-%02d", $tahun, $bulan);
                    $tagihan = $matriksTagihan->get($p->id)?->get($periodeSel);

                    if (! $tagihan) {
                        $row[] = "-";
                        continue;
                    }

                    $totalSetahun += $tagihan->total_terbayar;

                    $metodeList = $tagihan->pembayaranAktif->pluck("metode")->unique();
                    $metode = match (true) {
                        $metodeList->count() > 1 => "Tunai+TF",
                        $metodeList->first() === "transfer" => "TF",
                        $metodeList->first() === "tunai" => "Tunai",
                        default => "",
                    };

                    $row[] = match ($tagihan->status_kode) {
                        "lunas" => "Lunas ({$tagihan->total_terbayar}" . ($metode ? " {$metode}" : "") . ")",
                        "kurang_bayar" => "Kurang {$tagihan->sisa_tagihan} (Masuk {$tagihan->total_terbayar}" . ($metode ? " {$metode}" : "") . ")",
                        "menunggak" => "Menunggak",
                        default => "Belum Bayar",
                    };
                }

                $row[] = $totalSetahun;
                fputcsv($out, $row);
            }

            fclose($out);
        }, $namaFile, ["Content-Type" => "text/csv; charset=UTF-8"]);
    }

    public function exportPendapatan(Request $request): StreamedResponse
    {
        $periode = $this->parsePeriode($request->query("periode"));
        [$tahun, $bulan] = array_map("intval", explode("-", $periode));

        $pembayarans = Pembayaran::with(["tagihan.pelanggan", "pencatat"])
            ->whereNull("dibatalkan_pada")
            ->whereYear("tanggal_bayar", $tahun)
            ->whereMonth("tanggal_bayar", $bulan)
            ->orderBy("tanggal_bayar")
            ->orderBy("id")
            ->get();

        $namaFile = "laporan-pendapatan-fca-net-{$periode}.csv";

        return response()->streamDownload(function () use ($pembayarans) {
            $out = fopen("php://output", "w");
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                "No", "Tanggal Bayar", "Nama Pelanggan", "No. HP",
                "Periode Tagihan", "Metode", "Nominal (Rp)", "Catatan", "Dicatat Oleh",
            ]);

            $no = 1;
            foreach ($pembayarans as $b) {
                fputcsv($out, [
                    $no++,
                    $b->tanggal_bayar->format("d/m/Y"),
                    $b->tagihan->pelanggan->nama,
                    $b->tagihan->pelanggan->no_hp,
                    $b->tagihan->periode,
                    strtoupper($b->metode),
                    $b->jumlah_bayar,
                    $b->catatan ?? "-",
                    $b->pencatat->nama,
                ]);
            }

            fclose($out);
        }, $namaFile, ["Content-Type" => "text/csv; charset=UTF-8"]);
    }

    public function exportTunggakan(Request $request): StreamedResponse
    {
        $periode = $this->parsePeriode($request->query("periode"));

        $belumLunas = Tagihan::with(["pelanggan.paket"])
            ->withSum(
                ["pembayaran as total_terbayar_sum" => fn ($q) => $q->whereNull("dibatalkan_pada")],
                "jumlah_bayar"
            )
            ->where("periode", $periode)
            ->filterStatus("belum_lunas")
            ->orderBy("jatuh_tempo")
            ->orderBy("id_pelanggan")
            ->get();

        $namaFile = "laporan-tunggakan-fca-net-{$periode}.csv";

        return response()->streamDownload(function () use ($belumLunas) {
            $out = fopen("php://output", "w");
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                "No", "Nama Pelanggan", "No. HP", "Alamat", "Paket", "Siklus",
                "Periode", "Jatuh Tempo", "Tagihan (Rp)", "Terbayar (Rp)", "Sisa (Rp)", "Status",
            ]);

            $no = 1;
            foreach ($belumLunas as $t) {
                fputcsv($out, [
                    $no++,
                    $t->pelanggan->nama,
                    $t->pelanggan->no_hp,
                    $t->pelanggan->alamat,
                    $t->pelanggan->paket->kecepatan_mbps . " Mbps",
                    "Tgl " . $t->pelanggan->siklus_tagihan,
                    $t->periode,
                    $t->jatuh_tempo->format("d/m/Y"),
                    $t->jumlah_tagihan,
                    $t->total_terbayar,
                    $t->sisa_tagihan,
                    $t->status_label,
                ]);
            }

            fclose($out);
        }, $namaFile, ["Content-Type" => "text/csv; charset=UTF-8"]);
    }

    private function parsePeriode(?string $input): string
    {
        $periode = trim((string) $input);

        if (preg_match("/^\d{4}-(0[1-9]|1[0-2])$/", $periode)) {
            return $periode;
        }

        return now()->format("Y-m");
    }
}