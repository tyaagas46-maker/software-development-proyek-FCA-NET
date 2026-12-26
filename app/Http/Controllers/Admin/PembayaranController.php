<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PembayaranController extends Controller
{
    public function store(Request $request, Tagihan $tagihan): RedirectResponse
    {
        $validated = $request->validate([
            'jumlah_bayar' => ['required', 'integer', 'min:1'],
            'metode' => ['required', Rule::in(['tunai', 'transfer'])],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'jumlah_bayar.required' => 'Nominal pembayaran wajib diisi.',
            'jumlah_bayar.integer' => 'Nominal pembayaran harus berupa angka bulat.',
            'jumlah_bayar.min' => 'Nominal pembayaran minimal Rp1.',
            'metode.required' => 'Metode pembayaran wajib dipilih.',
            'metode.in' => 'Metode pembayaran hanya Tunai atau Transfer.',
            'tanggal_bayar.required' => 'Tanggal bayar wajib diisi.',
            'tanggal_bayar.date' => 'Format tanggal bayar tidak valid.',
            'tanggal_bayar.before_or_equal' => 'Tanggal bayar tidak boleh melebihi hari ini.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ]);

        DB::transaction(function () use ($tagihan, $validated) {
            // Kunci baris tagihan agar tidak terjadi double input jika tombol diklik 2x
            $tagihanLocked = Tagihan::whereKey($tagihan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $sisa = $tagihanLocked->sisa_tagihan;

            if ($sisa <= 0) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Tagihan ini sudah lunas.',
                ]);
            }

            if ($validated['jumlah_bayar'] > $sisa) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Nominal melebihi sisa tagihan (maksimal Rp' . number_format($sisa, 0, ',', '.') . ').',
                ]);
            }

            Pembayaran::create([
                'id_tagihan' => $tagihanLocked->id,
                'jumlah_bayar' => $validated['jumlah_bayar'],
                'metode' => $validated['metode'],
                'tanggal_bayar' => $validated['tanggal_bayar'],
                'catatan' => $validated['catatan'] ?? null,
                'dicatat_oleh' => auth()->id(),
            ]);
        });

        return redirect()->route('admin.tagihan.show', $tagihan)
            ->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function batal(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_batal' => ['required', 'string', 'min:3', 'max:300'],
        ], [
            'alasan_batal.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_batal.min' => 'Alasan pembatalan minimal 3 karakter.',
            'alasan_batal.max' => 'Alasan pembatalan maksimal 300 karakter.',
        ]);

        if ($pembayaran->isDibatalkan()) {
            return redirect()->route('admin.tagihan.show', $pembayaran->id_tagihan)
                ->with('error', 'Pembayaran ini sudah dibatalkan sebelumnya.');
        }

        $catatanLama = trim((string) $pembayaran->catatan);
        $infoBatal = '[DIBATALKAN oleh ' . auth()->user()->nama . ' pada ' . now()->format('d/m/Y H:i') . ': ' . $validated['alasan_batal'] . ']';

        $pembayaran->update([
            'dibatalkan_pada' => now(),
            'catatan' => $catatanLama !== '' ? $catatanLama . "\n" . $infoBatal : $infoBatal,
        ]);

        return redirect()->route('admin.tagihan.show', $pembayaran->id_tagihan)
            ->with('success', 'Pembayaran berhasil dibatalkan dan tidak lagi dihitung dalam total tagihan.');
    }
}