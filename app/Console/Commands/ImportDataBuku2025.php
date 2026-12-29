<?php

namespace App\Console\Commands;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Support\PhoneHelper;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportDataBuku2025 extends Command
{
    protected $signature = 'impor:buku2025
                            {file? : Lokasi file CSV (default: storage/app/impor_buku_2025.csv)}
                            {--dry-run : Simulasi validasi CSV tanpa menyimpan ke database}';

    protected $description = 'Impor data pelanggan dan riwayat pembayaran buku catatan tahun 2025 dari file CSV';

    private array $kolomBulan = [
        1 => 'jan', 2 => 'feb', 3 => 'mar', 4 => 'apr',
        5 => 'mei', 6 => 'jun', 7 => 'jul', 8 => 'agu',
        9 => 'sep', 10 => 'okt', 11 => 'nov', 12 => 'des',
    ];

    public function handle(): int
    {
        $path = $this->argument('file') ?: storage_path('app/impor_buku_2025.csv');
        $isDryRun = (bool) $this->option('dry-run');

        if (! file_exists($path)) {
            $this->error("File CSV tidak ditemukan di: {$path}");
            return self::FAILURE;
        }

        $admin = User::where('role', 'admin')->first();
        if (! $admin) {
            $this->error('Belum ada akun admin di tabel users. Jalankan UserSeeder terlebih dahulu.');
            return self::FAILURE;
        }

        $pakets = Paket::all()->keyBy(fn ($p) => strtolower(str_replace([' ', 'mbps'], '', $p->kecepatan_mbps)));
        if ($pakets->isEmpty()) {
            $this->error('Tabel paket masih kosong. Jalankan PaketSeeder terlebih dahulu.');
            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            $this->error('Gagal membuka file CSV.');
            return self::FAILURE;
        }

        // Deteksi otomatis pemisah koma (,) atau titik koma (;) khas Excel Indonesia
        $barisPertama = fgets($handle);
        if ($barisPertama === false) {
            fclose($handle);
            $this->error('File CSV kosong.');
            return self::FAILURE;
        }
        $delimiter = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter, escape: '\\');
        if (! $header) {
            fclose($handle);
            $this->error('Header CSV tidak terbaca.');
            return self::FAILURE;
        }

        // Bersihkan UTF-8 BOM jika CSV diekspor langsung dari Microsoft Excel
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $kolomWajib = ['nama', 'no_hp', 'alamat', 'paket', 'tarif', 'siklus'];
        foreach ($kolomWajib as $wajib) {
            if (! in_array($wajib, $header, true)) {
                fclose($handle);
                $this->error("Kolom wajib '{$wajib}' tidak ditemukan pada header CSV.");
                return self::FAILURE;
            }
        }

        $statistik = ['pelanggan' => 0, 'tagihan' => 0, 'pembayaran' => 0, 'error' => 0];
        $barisKe = 1;

        DB::beginTransaction();
        try {
            while (($cols = fgetcsv($handle, 0, $delimiter, escape: '\\')) !== false) {
                $barisKe++;

                // Lewati baris kosong
                if (count(array_filter($cols, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                if (count($cols) !== count($header)) {
                    $this->warn("Baris {$barisKe} dilewati: jumlah kolom tidak sesuai header.");
                    $statistik['error']++;
                    continue;
                }

                $row = array_combine($header, $cols);
                $nama = trim((string) $row['nama']);
                $noHp = PhoneHelper::normalizeLoginIdentifier((string) $row['no_hp']);
                $alamat = trim((string) $row['alamat']);
                $paketKey = strtolower(str_replace([' ', 'mbps'], '', (string) $row['paket']));
                $tarif = $this->parseNominalUang((string) $row['tarif']);
                $siklus = (int) trim((string) $row['siklus']);

                if ($nama === '' || str_contains(strtolower($nama), 'dicoret') || ! preg_match('/^08[0-9]{7,13}$/', $noHp)) {
                    $this->warn("Baris {$barisKe} ({$nama}) dilewati: nama kosong/dicoret atau nomor HP '{$row['no_hp']}' tidak valid.");
                    $statistik['error']++;
                    continue;
                }

                $paket = $pakets->get($paketKey);
                if (! $paket) {
                    $this->warn("Baris {$barisKe} ({$nama}) dilewati: paket '{$row['paket']}' tidak ditemukan di tabel paket.");
                    $statistik['error']++;
                    continue;
                }

                if (! in_array($siklus, [5, 21], true)) {
                    $this->warn("Baris {$barisKe} ({$nama}) dilewati: siklus harus 5 atau 21.");
                    $statistik['error']++;
                    continue;
                }

                $tarifEfektif = $tarif > 0 ? $tarif : $paket->tarif_standar;
                $tarifKhusus = $tarifEfektif !== $paket->tarif_standar ? $tarifEfektif : null;

                $pelanggan = Pelanggan::updateOrCreate(
                    ['no_hp' => $noHp],
                    [
                        'nama' => $nama,
                        'alamat' => $alamat !== '' ? $alamat : '-',
                        'id_paket' => $paket->id,
                        'tarif_khusus' => $tarifKhusus,
                        'status' => 'aktif',
                        'siklus_tagihan' => $siklus,
                    ]
                );
                $statistik['pelanggan']++;

                // Proses kolom Jan..Des 2025
                foreach ($this->kolomBulan as $angkaBulan => $namaKolom) {
                    if (! array_key_exists($namaKolom, $row)) {
                        continue;
                    }

                    $isi = trim((string) $row[$namaKolom]);
                    $isiLower = mb_strtolower($isi);

                    // Penanda jika pelanggan belum berlangganan / berhenti pada bulan tersebut
                    if (in_array($isiLower, ['-', 'skip', 'x', 'belum_pasang'], true)) {
                        continue;
                    }

                    if (in_array($isiLower, ['pts', 'putus'], true)) {
                        $pelanggan->update(['status' => 'nonaktif']);
                        break;
                    }

                    $periode = sprintf('2025-%02d', $angkaBulan);
                    $jatuhTempo = Carbon::create(2025, $angkaBulan, $siklus)->toDateString();

                    $tagihan = Tagihan::firstOrCreate(
                        ['id_pelanggan' => $pelanggan->id, 'periode' => $periode],
                        ['jumlah_tagihan' => $tarifEfektif, 'jatuh_tempo' => $jatuhTempo]
                    );

                    if ($tagihan->wasRecentlyCreated) {
                        $statistik['tagihan']++;
                    }

                    $parsed = $this->parsePembayaranSel($isi, $tagihan->jumlah_tagihan);
                    if ($parsed['nominal'] > 0 && ! $tagihan->pembayaran()->exists()) {
                        Pembayaran::create([
                            'id_tagihan' => $tagihan->id,
                            'jumlah_bayar' => $parsed['nominal'],
                            'metode' => $parsed['metode'],
                            'tanggal_bayar' => $jatuhTempo,
                            'catatan' => 'Impor data buku 2025',
                            'dicatat_oleh' => $admin->id,
                        ]);
                        $statistik['pembayaran']++;
                    }
                }
            }

            if ($isDryRun) {
                DB::rollBack();
                $this->info('--- MODE DRY-RUN (Database tidak diubah) ---');
            } else {
                DB::commit();
                $this->info('--- IMPOR SELESAI ---');
            }

            $this->line("Pelanggan diproses : {$statistik['pelanggan']}");
            $this->line("Tagihan 2025 baru  : {$statistik['tagihan']}");
            $this->line("Pembayaran 2025    : {$statistik['pembayaran']}");
            $this->line("Baris dilewati     : {$statistik['error']}");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("Terjadi kesalahan pada baris {$barisKe}: " . $e->getMessage());
            return self::FAILURE;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Memaknai isi sel buku catatan 2025 secara ketat.
     */
    private function parsePembayaranSel(string $isi, int $tarif): array
    {
        $lower = mb_strtolower(trim($isi));
        $metode = (str_contains($lower, 'tf') || str_contains($lower, 'transfer'))
            ? 'transfer'
            : 'tunai';

        if (in_array($lower, ['lunas', 'tf', 'transfer', 'tunai', 'v', 'ok', 'ya', '✓', '✔', '☑'], true)) {
            return ['nominal' => $tarif, 'metode' => $metode];
        }

        $angka = $this->parseNominalUang($isi);
        if ($angka > 0) {
            return ['nominal' => $angka, 'metode' => $metode];
        }

        return ['nominal' => 0, 'metode' => $metode];
    }

    private function parseNominalUang(string $isi): int
    {
        $clean = mb_strtolower(trim($isi));
        // Hapus prefiks Rp (dengan/tanpa titik/spasi) dan label metode pembayaran,
        // termasuk yang menempel pada angka seperti "Rp130.000" atau "130.000tf".
        $clean = preg_replace('/\brp\.?\s*/u', '', $clean);
        $clean = preg_replace('/(?<![a-z])(?:lunas|transfer|tf|tunai)(?![a-z])/u', '', $clean);
        $clean = preg_replace('/\s+/', '', $clean);

        if ($clean === '' || ! preg_match('/^(\d{1,3}([.,]\d{3})+|\d+)$/', $clean)) {
            return 0;
        }

        $angka = (int) preg_replace('/[^0-9]/', '', $clean);

        return $angka >= 1000 ? $angka : 0;
    }
}
