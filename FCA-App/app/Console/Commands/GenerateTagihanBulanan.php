<?php

namespace App\Console\Commands;

use App\Services\TagihanGeneratorService;
use Illuminate\Console\Command;

class GenerateTagihanBulanan extends Command
{
    protected $signature = 'tagihan:generate {periode? : Format YYYY-MM, kosongkan untuk bulan ini}';

    protected $description = 'Generate tagihan bulanan untuk semua pelanggan aktif';

    public function handle(TagihanGeneratorService $generator): int
    {
        $periode = $this->argument('periode');

        if ($periode && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $this->error('Format periode harus YYYY-MM (contoh: 2026-12).');
            return self::FAILURE;
        }

        $hasil = $generator->generateUntukPeriode($periode);

        $this->info("Periode {$hasil['periode']}: {$hasil['dibuat']} tagihan dibuat, {$hasil['dilewati']} dilewati (sudah ada).");

        return self::SUCCESS;
    }
}