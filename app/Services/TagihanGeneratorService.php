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
     * Aman dipanggil berkali-kali maupun bersamaan karena memakai insertOrIgnore
     * yang tidak membatalkan transaksi pada PostgreSQL saat terjadi duplikat.
     *
     * @return array{periode: string, dibuat: int, dilewati: int}
     */
    public function generateUntukPeriode(?string $periode = null): array
    {
        $periode = $periode ?: now()->format('Y-m');
        $awalBulan = Carbon::parse($periode . '-01');

        return DB::transaction(function () use ($periode, $awalBulan) {
            $pelanggansAktif = Pelanggan::with('paket')
                ->where('status', 'aktif')
                ->get();

            $dibuat = 0;
            $dilewati = 0;

            foreach ($pelanggansAktif as $pelanggan) {
                $jatuhTempo = $awalBulan->copy()
                    ->day((int) $pelanggan->siklus_tagihan) // 5 atau 21
                    ->toDateString();

                $sekarang = now();
                $jumlahDibuat = Tagihan::query()->insertOrIgnore([
                    'id_pelanggan' => $pelanggan->id,
                    'periode' => $periode,
                    'jumlah_tagihan' => $pelanggan->tarif_aktif,
                    'jatuh_tempo' => $jatuhTempo,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]);

                if ($jumlahDibuat > 0) {
                    $dibuat++;
                } else {
                    $dilewati++;
                }
            }

            return [
                'periode' => $periode,
                'dibuat' => $dibuat,
                'dilewati' => $dilewati,
            ];
        });
    }
}
