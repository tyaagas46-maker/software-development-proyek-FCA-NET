<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tagihan;
use App\Services\TagihanGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TagihanController extends Controller
{
    public function index(Request $request): View
    {
        // Default tampilkan bulan berjalan kecuali filter periode dikirim manual
        $periode = $request->has('periode')
            ? trim((string) $request->query('periode'))
            : now()->format('Y-m');

        $query = Tagihan::with(['pelanggan.paket'])
            ->withSum(
                ['pembayaran as total_terbayar_sum' => fn ($q) => $q->whereNull('dibatalkan_pada')],
                'jumlah_bayar'
            );

        if ($periode !== '') {
            $query->where('periode', $periode);
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->whereHas('pelanggan', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        if ($siklus = $request->query('siklus_tagihan')) {
            $query->whereHas('pelanggan', function ($q) use ($siklus) {
                $q->where('siklus_tagihan', (int) $siklus);
            });
        }

        if ($status = $request->query('status')) {
            $query->filterStatus($status);
        }

        $tagihans = $query->orderBy('jatuh_tempo')
            ->orderBy('id_pelanggan')
            ->paginate(20)
            ->withQueryString();

        // Ringkasan angka untuk periode yang dipilih
        $ringkasan = null;
        if ($periode !== '') {
            $semuaPeriode = Tagihan::where('periode', $periode)
                ->withSum(
                    ['pembayaran as total_terbayar_sum' => fn ($q) => $q->whereNull('dibatalkan_pada')],
                    'jumlah_bayar'
                )
                ->get();

            $ringkasan = [
                'jumlah_tagihan' => $semuaPeriode->count(),
                'total_nominal' => $semuaPeriode->sum('jumlah_tagihan'),
                'total_terbayar' => $semuaPeriode->sum(fn ($t) => min($t->jumlah_tagihan, $t->total_terbayar)),
                'lunas' => $semuaPeriode->where('status_kode', 'lunas')->count(),
                'kurang_bayar' => $semuaPeriode->where('status_kode', 'kurang_bayar')->count(),
                'menunggak' => $semuaPeriode->where('status_kode', 'menunggak')->count(),
                'belum_bayar' => $semuaPeriode->where('status_kode', 'belum_bayar')->count(),
            ];
        }

        return view('admin.tagihan.index', compact('tagihans', 'periode', 'ringkasan'));
    }

    public function generate(Request $request, TagihanGeneratorService $generator): RedirectResponse
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ], [
            'periode.regex' => 'Format periode harus YYYY-MM (contoh: 2026-12).',
        ]);

        $hasil = $generator->generateUntukPeriode($validated['periode'] ?? null);

        return redirect()->route('admin.tagihan.index', ['periode' => $hasil['periode']])
            ->with(
                'success',
                "Tagihan periode {$hasil['periode']} berhasil dibuat: {$hasil['dibuat']} tagihan baru, {$hasil['dilewati']} dilewati karena sudah ada."
            );
    }

    public function show(Tagihan $tagihan): View
    {
        $tagihan->load([
            'pelanggan.paket',
            'pembayaran' => fn ($q) => $q->with('pencatat')->latest('tanggal_bayar')->latest('id'),
            'pengingat' => fn ($q) => $q->with('admin')->latest('tanggal_kirim'),
        ]);

        return view('admin.tagihan.show', compact('tagihan'));
    }
}