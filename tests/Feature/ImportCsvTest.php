<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportCsvTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'nama' => 'Admin',
            'username' => 'admin',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
    }

    public function test_dry_run_impor_semua_csv_storage(): void
    {
        $this->buatAdmin();

        $this->artisan('impor:csv', [
            'path' => base_path('_Notes/Storage'),
            '--dry-run' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('pelanggan', 0);
    }

    public function test_impor_csv_memparsing_format_rupiah_beragam_dan_paket_tanpa_mbps(): void
    {
        $this->buatAdmin();

        $tmpDir = sys_get_temp_dir() . '/fcanet_csv_format_' . uniqid();
        mkdir($tmpDir);
        $csvFile = $tmpDir . '/1_KarangPakis2026-5.csv';

        $out = fopen($csvFile, 'w');
        fputcsv($out, ['No', 'Nama', 'Mbps', 'Bulanan', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'], escape: '\\');
        fputcsv($out, ['1', 'FormatUang', '15-25', 'Rp. 130.000', 'Rp.130.000', 'Rp130.000', '130.000tf', '', '', '', '', '', '150.000 lunas', '', '', ''], escape: '\\');
        fputcsv($out, ['2', 'TanpaMbps', '', 'Rp 100.000', 'Rp100.000', '', '', '', '', '', '', '', '', '', '', ''], escape: '\\');
        fclose($out);

        try {
            $this->artisan('impor:csv', ['path' => $csvFile])->assertExitCode(0);

            $format = Pelanggan::where('nama', 'FormatUang')->firstOrFail();
            $this->assertSame(130000, $format->tarif_aktif);
            $this->assertSame(130000, Tagihan::where('id_pelanggan', $format->id)->where('periode', '2026-01')->firstOrFail()->total_terbayar);
            $this->assertSame(130000, Tagihan::where('id_pelanggan', $format->id)->where('periode', '2026-02')->firstOrFail()->total_terbayar);
            $this->assertSame(130000, Tagihan::where('id_pelanggan', $format->id)->where('periode', '2026-03')->firstOrFail()->total_terbayar);
            $this->assertSame('transfer', Tagihan::where('id_pelanggan', $format->id)->where('periode', '2026-03')->firstOrFail()->pembayaranAktif()->firstOrFail()->metode);
            $this->assertSame(150000, Tagihan::where('id_pelanggan', $format->id)->where('periode', '2026-09')->firstOrFail()->total_terbayar);

            $tanpaMbps = Pelanggan::where('nama', 'TanpaMbps')->firstOrFail();
            $this->assertSame(100000, $tanpaMbps->tarif_aktif);
            $this->assertSame('umum', $tanpaMbps->paket->kecepatan_mbps);
            $this->assertSame('Paket Umum (Belum Diisi)', $tanpaMbps->paket->nama_paket);
            $this->assertSame('Belum diisi', $tanpaMbps->paket->kecepatan_label);
            $this->assertSame(100000, Tagihan::where('id_pelanggan', $tanpaMbps->id)->where('periode', '2026-01')->firstOrFail()->total_terbayar);
        } finally {
            @unlink($csvFile);
            @rmdir($tmpDir);
        }
    }

    public function test_impor_csv_menangani_semua_kasus_nyata_dan_rerun_tidak_menghidupkan_pembayaran_batal(): void
    {
        $this->buatAdmin();

        $tmpDir = sys_get_temp_dir() . '/fcanet_csv_test_' . uniqid();
        mkdir($tmpDir);
        $csvFile = $tmpDir . '/1_KarangPakis2026-5.csv';

        $content = implode("\n", [
            'No,Nama,Mbps,Bulanan,Jan,Feb,Mar,Apr,Mei,Jun,Jul,Agu,Sep,Okt,Nov,Des',
            '1,(dicoret),15-25,"110,000","110,000",,,,,,,,,,,',
            '2,Arifin,15-25,"100,000",✓,Lunas 6 bln,tgl 21,,,,,,,,,',
            '3,BudiPutus,25-35,"130,000","130,000",PTS,-,-,,,,,,,,',
            '4,TanpaBulanan,,,"100,000","100,000","100,000",,,,,,,,,',
            '5,Nanat,15-25,"100,000",-,-,-,-,"100,000",,,,,,,,',
            '6,Guntur,15-25,"70,000","70,000","70,000",,"140,000","70,000",,,,,,,,',
        ]);

        file_put_contents($csvFile, $content);

        try {
            $this->artisan('impor:csv', ['path' => $csvFile])->assertExitCode(0);

            // 1. (dicoret) dilewati
            $this->assertDatabaseMissing('pelanggan', ['nama' => '(dicoret)']);

            // 2. ✓ dianggap lunas penuh; "Lunas 6 bln" dan "tgl 21" tidak dicatat sebagai Rp6 / Rp21
            $arifin = Pelanggan::where('nama', 'Arifin')->firstOrFail();
            $this->assertSame(100000, Tagihan::where('id_pelanggan', $arifin->id)->where('periode', '2026-01')->first()->total_terbayar);
            $this->assertSame(0, Tagihan::where('id_pelanggan', $arifin->id)->where('periode', '2026-02')->first()->total_terbayar);
            $this->assertSame(0, Tagihan::where('id_pelanggan', $arifin->id)->where('periode', '2026-03')->first()->total_terbayar);

            // 3. PTS -> pelanggan nonaktif & hanya tagihan sebelum bulan putus
            $budi = Pelanggan::where('nama', 'BudiPutus')->firstOrFail();
            $this->assertSame('nonaktif', $budi->status);
            $this->assertSame(1, Tagihan::where('id_pelanggan', $budi->id)->count());

            // 4. Bulanan kosong diinferensi dari riwayat pembayaran
            $tanpaBulanan = Pelanggan::where('nama', 'TanpaBulanan')->firstOrFail();
            $this->assertSame(100000, $tanpaBulanan->tarif_aktif);

            // 5. Sel "-" tidak ditagih
            $nanat = Pelanggan::where('nama', 'Nanat')->firstOrFail();
            $this->assertDatabaseMissing('tagihan', ['id_pelanggan' => $nanat->id, 'periode' => '2026-01']);
            $this->assertDatabaseHas('tagihan', ['id_pelanggan' => $nanat->id, 'periode' => '2026-05']);

            // 6. Rapel 2 bulan (Mar kosong, Apr 140.000 dengan tarif 70.000) terbagi ke Mar & Apr
            $guntur = Pelanggan::where('nama', 'Guntur')->firstOrFail();
            $this->assertSame(70000, Tagihan::where('id_pelanggan', $guntur->id)->where('periode', '2026-03')->first()->total_terbayar);
            $this->assertSame(70000, Tagihan::where('id_pelanggan', $guntur->id)->where('periode', '2026-04')->first()->total_terbayar);

            // 7. Pembayaran yang dibatalkan admin tidak dihidupkan lagi saat re-run
            $tagihanArifinJan = Tagihan::where('id_pelanggan', $arifin->id)->where('periode', '2026-01')->firstOrFail();
            $pembayaranJan = Pembayaran::where('id_tagihan', $tagihanArifinJan->id)->firstOrFail();
            $pembayaranJan->update(['dibatalkan_pada' => now()]);

            $this->artisan('impor:csv', ['path' => $csvFile])->assertExitCode(0);
            $this->assertSame(1, Pembayaran::where('id_tagihan', $tagihanArifinJan->id)->count());
            $this->assertSame(0, $tagihanArifinJan->fresh()->total_terbayar);
        } finally {
            @unlink($csvFile);
            @rmdir($tmpDir);
        }
    }
}
