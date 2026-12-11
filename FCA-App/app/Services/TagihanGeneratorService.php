<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TagihanGeneratorService
{
    /**
     * Membuat tagihan bulanan untuk seluruh pelanggan aktif pada periode tertentu (YYYY-MM).
     * Aman dipanggil berkali-kali karena otomatis melewati pelanggan yang sudah punya tagihan.
     *
     * @return array{periode: string, dibuat: int, dilewati: int}
     */
    public function generateUntukPeriode(?string $periode = null): array
    {
        $periode = $periode ?: now()->format('Y-m');
        $awalBulan = Carbon::parse($periode . '-01');

        return DB::transaction(function () use ($periode, $awalBulan) {
            // Ambil ID pelanggan yang sudah punya tagihan pada periode ini dalam 1 query
            $sudahAdaIds = Tagihan::where('periode', $periode)
                ->pluck('id_pelanggan')
                ->flip();

            $pelanggansAktif = Pelanggan::with('paket')
                ->where('status', 'aktif')
                ->get();

            $dibuat = 0;
            $dilewati = 0;

            foreach ($pelanggansAktif as $pelanggan) {
                if (isset($sudahAdaIds[$pelanggan->id])) {
                    $dilewati++;
                    continue;
                }

                $jatuhTempo = $awalBulan->copy()
                    ->day((int) $pelanggan->siklus_tagihan) // 5 atau 21
                    ->toDateString();

                Tagihan::create([
                    'id_pelanggan' => $pelanggan->id,
                    'periode' => $periode,
                    'jumlah_tagihan' => $pelanggan->tarif_aktif,
                    'jatuh_tempo' => $jatuhTempo,
                ]);

                $dibuat++;
            }

            return [
                'periode' => $periode,
                'dibuat' => $dibuat,
                'dilewati' => $dilewati,
            ];
        });
    }
}