<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengingat;
use App\Models\Tagihan;
use App\Support\PhoneHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengingatController extends Controller
{
    public function index(Request $request): View
    {
        $periode = $request->has('periode')
            ? trim((string) $request->query('periode'))
            : now()->format('Y-m');

        $statusTagihan = $request->query('status', 'belum_lunas');
        $statusPengingat = $request->query('status_pengingat', 'semua');

        $query = Tagihan::with([
            'pelanggan.paket',
            'pengingat' => fn ($q) => $q->with('admin')->latest('tanggal_kirim'),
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

    public function kirim(Tagihan $tagihan): RedirectResponse
    {
        $tagihan->load(['pelanggan.paket', 'pembayaranAktif']);

        if ($tagihan->status_kode === 'lunas') {
            return back()->with('error', 'Tagihan ini sudah lunas, tidak perlu dikirim pengingat.');
        }

        if (blank($tagihan->pelanggan->no_hp)) {
            return back()->with('error', 'Nomor HP pelanggan ini belum diisi. Lengkapi di menu Data Pelanggan terlebih dahulu.');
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

        return redirect()->away($waUrl);
    }

    private function buatPesanWhatsApp(Tagihan $tagihan): string
    {
        $pelanggan = $tagihan->pelanggan;
        $namaBulan = Carbon::parse($tagihan->periode . '-01')
            ->locale('id')
            ->translatedFormat('F Y');
        $jatuhTempo = $tagihan->jatuh_tempo->format('d/m/Y');
        $namaPaket = $pelanggan->paket?->kecepatan_mbps
            ? "Paket {$pelanggan->paket->kecepatan_mbps} Mbps"
            : 'WiFi FCA Net';

        $formatRp = fn (int $nominal): string => 'Rp' . number_format($nominal, 0, ',', '.');

        if ($tagihan->status_kode === 'kurang_bayar') {
            return "Halo Bapak/Ibu {$pelanggan->nama},\n"
                . "Kami dari *FCA Net Karangpakis* menginformasikan rincian tagihan internet Anda untuk periode *{$namaBulan}* ({$namaPaket}):\n"
                . "- Total Tagihan: {$formatRp($tagihan->jumlah_tagihan)}\n"
                . "- Sudah Dibayar: {$formatRp($tagihan->total_terbayar)}\n"
                . "- Sisa Tagihan: *{$formatRp($tagihan->sisa_tagihan)}* (Jatuh tempo: {$jatuhTempo})\n\n"
                . "Mohon kesediaannya untuk melunasi sisa tagihan tersebut. Terima kasih.";
        }

        if ($tagihan->status_kode === 'menunggak') {
            return "Halo Bapak/Ibu {$pelanggan->nama},\n"
                . "Kami dari *FCA Net Karangpakis* menginformasikan bahwa tagihan internet Anda untuk periode *{$namaBulan}* ({$namaPaket}) "
                . "sebesar *{$formatRp($tagihan->jumlah_tagihan)}* telah melewati jatuh tempo (*{$jatuhTempo}*).\n\n"
                . "Mohon kesediaannya untuk segera melakukan pembayaran. Terima kasih atas perhatiannya.";
        }

        // Status belum_bayar (pengingat menjelang jatuh tempo)
        return "Halo Bapak/Ibu {$pelanggan->nama},\n"
            . "Kami dari *FCA Net Karangpakis* mengingatkan tagihan internet Anda untuk periode *{$namaBulan}* ({$namaPaket}) "
            . "sebesar *{$formatRp($tagihan->jumlah_tagihan)}* dengan jatuh tempo pada *{$jatuhTempo}*.\n\n"
            . "Terima kasih telah menggunakan layanan FCA Net.";
    }
}