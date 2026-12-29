<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengingat;
use App\Models\Tagihan;
use App\Support\PhoneHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengingatController extends Controller
{
    public function index(Request $request): View
    {
        if (! $request->has('periode')) {
            $periode = now()->format('Y-m');
        } else {
            $rawPeriode = trim((string) $request->query('periode'));
            if ($rawPeriode === '') {
                $periode = '';
            } elseif (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawPeriode)) {
                $periode = $rawPeriode;
            } else {
                $periode = now()->format('Y-m');
            }
        }

        $statusTagihan = $request->query('status', 'belum_lunas');
        $statusPengingat = $request->query('status_pengingat', 'semua');

        $query = Tagihan::with([
            'pelanggan.paket',
            'pengingat' => fn ($q) => $q->with('admin')->latest('tanggal_kirim')->latest('id'),
        ])
            ->withCount('pengingat')
            ->withSum(
                ['pembayaran as total_terbayar_sum' => fn ($q) => $q->whereNull('dibatalkan_pada')],
                'jumlah_bayar'
            );

        if ($periode !== '') {
            $query->where('periode', $periode);
        }

        // Hanya tampilkan tagihan yang belum lunas (menunggak, kurang_bayar, belum_bayar)
        $statusDiizinkan = ['belum_lunas', 'menunggak', 'kurang_bayar', 'belum_bayar'];
        $query->filterStatus(
            in_array($statusTagihan, $statusDiizinkan, true) ? $statusTagihan : 'belum_lunas'
        );

        if ($siklus = $request->query('siklus_tagihan')) {
            $query->whereHas('pelanggan', fn ($q) => $q->where('siklus_tagihan', (int) $siklus));
        }

        if ($statusPengingat === 'belum_diingatkan') {
            $query->doesntHave('pengingat');
        } elseif ($statusPengingat === 'sudah_diingatkan') {
            $query->has('pengingat');
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->whereHas('pelanggan', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        // Urutkan yang belum pernah diingatkan di atas, lalu berdasarkan jatuh tempo terdekat
        $tagihans = $query->orderBy('pengingat_count')
            ->orderBy('jatuh_tempo')
            ->paginate(20)
            ->withQueryString();

        // Ringkasan status pengingat pada periode terpilih
        $ringkasan = null;
        if ($periode !== '') {
            $baseUnpaid = Tagihan::where('periode', $periode)->filterStatus('belum_lunas');
            $totalBelumLunas = (clone $baseUnpaid)->count();
            $sudahDiingatkan = (clone $baseUnpaid)->has('pengingat')->count();

            $ringkasan = [
                'periode_label' => Carbon::parse($periode . '-01')->locale('id')->translatedFormat('F Y'),
                'total_belum_lunas' => $totalBelumLunas,
                'belum_diingatkan' => $totalBelumLunas - $sudahDiingatkan,
                'sudah_diingatkan' => $sudahDiingatkan,
            ];
        }

        return view('admin.pengingat.index', compact(
            'tagihans',
            'periode',
            'statusTagihan',
            'statusPengingat',
            'ringkasan'
        ));
    }

    public function kirim(Request $request, Tagihan $tagihan): RedirectResponse|JsonResponse
    {
        $tagihan->load(['pelanggan.paket', 'pembayaranAktif']);

        if ($tagihan->status_kode === 'lunas') {
            $pesanError = 'Tagihan ini sudah lunas, tidak perlu dikirim pengingat.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $pesanError], 422)
                : back()->with('error', $pesanError);
        }

        if (blank($tagihan->pelanggan->no_hp)) {
            $pesanError = 'Nomor HP pelanggan ini belum diisi. Lengkapi di menu Data Pelanggan terlebih dahulu.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $pesanError], 422)
                : back()->with('error', $pesanError);
        }

        // Cegah pencatatan ganda jika admin tidak sengaja klik 2x dalam 1 menit
        $baruDikirim = Pengingat::where('id_tagihan', $tagihan->id)
            ->where('tanggal_kirim', '>=', now()->subMinute())
            ->exists();

        if (! $baruDikirim) {
            Pengingat::create([
                'id_tagihan' => $tagihan->id,
                'tanggal_kirim' => now(),
                'id_admin' => auth()->id(),
            ]);
        }

        $noWa = PhoneHelper::toWhatsAppFormat($tagihan->pelanggan->no_hp);
        $pesan = $this->buatPesanWhatsApp($tagihan);
        $waUrl = 'https://wa.me/' . $noWa . '?text=' . rawurlencode($pesan);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'wa_url' => $waUrl,
            ]);
        }

        return redirect()->away($waUrl);
    }

    private function buatPesanWhatsApp(Tagihan $tagihan): string
    {
        $pelanggan = $tagihan->pelanggan;
        $namaBulan = Carbon::parse($tagihan->periode . '-01')
            ->locale('id')
            ->translatedFormat('F Y');
        $jatuhTempo = $tagihan->jatuh_tempo->format('d/m/Y');
        $kecepatan = $pelanggan->paket?->kecepatan_mbps;
        $namaPaket = filled($kecepatan) && strtolower((string) $kecepatan) !== 'umum'
            ? "Paket {$pelanggan->paket->kecepatan_label}"
            : 'WiFi FCA Net';

        $formatRp = fn (int $nominal): string => 'Rp' . number_format($nominal, 0, ',', '.');

        if ($tagihan->status_kode === 'kurang_bayar') {
            return "Halo Bapak/Ibu {$pelanggan->nama},\n"
                . "Kami dari *FCA Net Karangpakis* menginformasikan rincian tagihan WiFi Anda untuk periode *{$namaBulan}* ({$namaPaket}):\n"
                . "- Total tagihan: {$formatRp($tagihan->jumlah_tagihan)}\n"
                . "- Sudah dibayar: {$formatRp($tagihan->total_terbayar)}\n"
                . "- Sisa tagihan: *{$formatRp($tagihan->sisa_tagihan)}* (jatuh tempo: {$jatuhTempo})\n\n"
                . "Mohon bantuannya untuk melunasi sisa tagihan tersebut. Terima kasih.";
        }

        if ($tagihan->status_kode === 'menunggak') {
            return "Halo Bapak/Ibu {$pelanggan->nama},\n"
                . "Kami dari *FCA Net Karangpakis* menginformasikan bahwa tagihan WiFi Anda untuk periode *{$namaBulan}* ({$namaPaket}) "
                . "sebesar *{$formatRp($tagihan->jumlah_tagihan)}* sudah melewati jatuh tempo (*{$jatuhTempo}*).\n\n"
                . "Mohon bantuannya untuk segera melakukan pembayaran. Terima kasih atas kerja samanya.";
        }

        // Status belum_bayar (pengingat menjelang jatuh tempo)
        return "Halo Bapak/Ibu {$pelanggan->nama},\n"
            . "Kami dari *FCA Net Karangpakis* mengingatkan bahwa tagihan WiFi Anda untuk periode *{$namaBulan}* ({$namaPaket}) "
            . "sebesar *{$formatRp($tagihan->jumlah_tagihan)}* jatuh tempo pada *{$jatuhTempo}*.\n\n"
            . "Terima kasih sudah menggunakan layanan FCA Net.";
    }
}