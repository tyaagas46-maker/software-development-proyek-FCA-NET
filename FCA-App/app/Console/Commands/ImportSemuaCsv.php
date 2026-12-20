<?php

namespace App\Console\Commands;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportSemuaCsv extends Command
{
    protected $signature = 'impor:csv
                            {path? : Path 1 file CSV atau folder (default: storage/app)}
                            {--dry-run : Simulasi validasi tanpa menyimpan ke database}';

    protected $description = 'Impor seluruh file CSV pembayaran FCA Net (format {No}_{Area}{Tahun}-{Siklus}.csv)';

    private array $kolomBulan = [
        1 => 'jan', 2 => 'feb', 3 => 'mar', 4 => 'apr',
        5 => 'mei', 6 => 'jun', 7 => 'jul', 8 => 'agu',
        9 => 'sep', 10 => 'okt', 11 => 'nov', 12 => 'des',
    ];

    /**
     * Tarif standar acuan saat membuat paket baru otomatis dari CSV.
     */
    private array $tarifStandarDefault = [
        '15/25' => 100000,
        '20/25' => 100000,
        '25/35' => 130000,
        '35/50' => 150000,
    ];

    public function handle(): int
    {
        $target = $this->argument('path') ?: storage_path('app');
        $isDryRun = (bool) $this->option('dry-run');

        $admin = User::where('role', 'admin')->first();
        if (! $admin) {
            $this->error('Belum ada akun admin di tabel users. Jalankan UserSeeder terlebih dahulu.');
            return self::FAILURE;
        }

        $files = $this->kumpulkanFileCsv($target);
        if (empty($files)) {
            $this->error("Tidak ada file CSV yang ditemukan di: {$target}");
            return self::FAILURE;
        }

        $this->info('Ditemukan ' . count($files) . ' file CSV.');

        $totalStat = [
            'pelanggan' => 0,
            'paket_baru' => 0,
            'tagihan' => 0,
            'pembayaran' => 0,
            'lebih_bayar' => 0,
            'kurang_bayar' => 0,
            'dilewati' => 0,
        ];

        $catatanCekManual = [];

        DB::beginTransaction();
        try {
            foreach ($files as $filePath) {
                $fileName = basename($filePath);
                $meta = $this->parseNamaFile($fileName);

                if (! $meta) {
                    $this->warn("File dilewati (nama tidak sesuai pola {No}_{Area}{Tahun}-{Siklus}.csv): {$fileName}");
                    $totalStat['dilewati']++;
                    continue;
                }

                $this->line("\nMemproses: <comment>{$fileName}</comment> -> Area: {$meta['alamat']}, Tahun: {$meta['tahun']}, Siklus: Tgl {$meta['siklus']}");

                $this->prosesSatuFile($filePath, $fileName, $meta, $admin->id, $totalStat, $catatanCekManual);
            }

            if ($isDryRun) {
                DB::rollBack();
                $this->info("\n=== HASIL DRY-RUN (Database TIDAK diubah) ===");
            } else {
                DB::commit();
                $this->info("\n=== IMPOR SEMUA FILE SELESAI ===");
            }

            $this->table(
                ['Metrik', 'Jumlah'],
                [
                    ['Pelanggan diproses', $totalStat['pelanggan']],
                    ['Paket baru otomatis dibuat', $totalStat['paket_baru']],
                    ['Tagihan baru dibuat', $totalStat['tagihan']],
                    ['Pembayaran dicatat', $totalStat['pembayaran']],
                    ['Kasus kurang bayar', $totalStat['kurang_bayar']],
                    ['Kasus bayar > bulanan (cek manual)', $totalStat['lebih_bayar']],
                    ['Baris/file dilewati', $totalStat['dilewati']],
                ]
            );

            if (! empty($catatanCekManual)) {
                $this->warn("\nDaftar transaksi untuk dicek manual (bayar melebihi bulanan / nama duplikat):");
                foreach (array_slice($catatanCekManual, 0, 30) as $pesan) {
                    $this->line(" - {$pesan}");
                }
                if (count($catatanCekManual) > 30) {
                    $this->line(' ... dan ' . (count($catatanCekManual) - 30) . ' catatan lainnya.');
                }
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Impor dibatalkan karena error: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function prosesSatuFile(
        string $filePath,
        string $fileName,
        array $meta,
        int $adminId,
        array &$stat,
        array &$catatanCekManual
    ): void {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new \RuntimeException("Gagal membuka file: {$fileName}");
        }

        try {
            // Deteksi pemisah kolom koma (,) vs titik koma (;)
            $barisPertama = fgets($handle);
            if ($barisPertama === false) {
                return;
            }
            $delimiter = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';
            rewind($handle);

            $header = fgetcsv($handle, 0, $delimiter);
            if (! $header) {
                return;
            }

            // Hapus UTF-8 BOM jika ada
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
            $jumlahHeader = count($header);

            foreach (['nama', 'mbps', 'bulanan'] as $kolomWajib) {
                if (! in_array($kolomWajib, $header, true)) {
                    throw new \RuntimeException("Kolom '{$kolomWajib}' tidak ditemukan di {$fileName}");
                }
            }

            $namaSudahAdaDiFile = [];
            $barisKe = 1;

            while (($cols = fgetcsv($handle, 0, $delimiter)) !== false) {
                $barisKe++;

                if (count(array_filter($cols, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                // Samakan jumlah kolom jika Excel menghilangkan koma kosong di akhir baris
                if (count($cols) < $jumlahHeader) {
                    $cols = array_pad($cols, $jumlahHeader, '');
                } elseif (count($cols) > $jumlahHeader) {
                    $cols = array_slice($cols, 0, $jumlahHeader);
                }

                $row = array_combine($header, $cols);
                $nama = trim((string) $row['nama']);
                $mbpsRaw = trim((string) $row['mbps']);
                $bulanan = (int) preg_replace('/[^0-9]/', '', (string) $row['bulanan']);

                if ($nama === '' || $bulanan <= 0) {
                    $this->warn("  [{$fileName} baris {$barisKe}] Dilewati (nama kosong atau bulanan <= 0).");
                    $stat['dilewati']++;
                    continue;
                }

                // Deteksi jika ada dua pelanggan bernama sama persis di 1 file
                $kunciNama = strtolower($nama);
                if (isset($namaSudahAdaDiFile[$kunciNama])) {
                    $catatanCekManual[] = "[{$fileName} baris {$barisKe}] Nama duplikat di file yang sama: '{$nama}'";
                }
                $namaSudahAdaDiFile[$kunciNama] = true;

                // Normalisasi paket: "15-25" -> "15/25"
                $kecepatan = $this->normalisasiKecepatan($mbpsRaw);
                $paket = Paket::where('kecepatan_mbps', $kecepatan)->first();

                if (! $paket) {
                    $tarifStandar = $this->tarifStandarDefault[$kecepatan] ?? $bulanan;
                    $paket = Paket::create([
                        'nama_paket' => "Paket {$kecepatan} Mbps",
                        'kecepatan_mbps' => $kecepatan,
                        'tarif_standar' => $tarifStandar,
                    ]);
                    $stat['paket_baru']++;
                }

                $tarifKhusus = $bulanan !== (int) $paket->tarif_standar ? $bulanan : null;

                // Cocokkan pelanggan berdasarkan nama + alamat (dusun) + siklus_tagihan
                $pelanggan = Pelanggan::updateOrCreate(
                    [
                        'nama' => $nama,
                        'alamat' => $meta['alamat'],
                        'siklus_tagihan' => $meta['siklus'],
                    ],
                    [
                        'id_paket' => $paket->id,
                        'tarif_khusus' => $tarifKhusus,
                        'status' => 'aktif',
                    ]
                );
                $stat['pelanggan']++;

                // Proses kolom Jan..Des
                foreach ($this->kolomBulan as $angkaBulan => $namaKolom) {
                    if (! array_key_exists($namaKolom, $row)) {
                        continue;
                    }

                    $isi = trim((string) $row[$namaKolom]);
                    $isiLower = strtolower($isi);

                    if (in_array($isiLower, ['skip', 'x', 'belum_pasang'], true)) {
                        continue;
                    }

                    $periode = sprintf('%04d-%02d', $meta['tahun'], $angkaBulan);
                    $jatuhTempo = Carbon::create($meta['tahun'], $angkaBulan, $meta['siklus'])->toDateString();

                    $tagihan = Tagihan::firstOrCreate(
                        [
                            'id_pelanggan' => $pelanggan->id,
                            'periode' => $periode,
                        ],
                        [
                            'jumlah_tagihan' => $bulanan,
                            'jatuh_tempo' => $jatuhTempo,
                        ]
                    );

                    if ($tagihan->wasRecentlyCreated) {
                        $stat['tagihan']++;
                    }

                    $parsed = $this->parsePembayaranSel($isi, $bulanan);
                    if ($parsed['nominal'] > 0 && ! $tagihan->pembayaranAktif()->exists()) {
                        $catatan = "Impor dari {$fileName}";

                        if ($parsed['nominal'] > $bulanan) {
                            $selisih = $parsed['nominal'] - $bulanan;
                            $catatan .= ' [Bayar lebih Rp' . number_format($selisih, 0, ',', '.') . ' dari tarif bulanan]';
                            $stat['lebih_bayar']++;
                            $catatanCekManual[] = "[{$fileName}] {$nama} ({$periode}): bayar Rp"
                                . number_format($parsed['nominal'], 0, ',', '.')
                                . ' > bulanan Rp' . number_format($bulanan, 0, ',', '.');
                        } elseif ($parsed['nominal'] < $bulanan) {
                            $stat['kurang_bayar']++;
                        }

                        Pembayaran::create([
                            'id_tagihan' => $tagihan->id,
                            'jumlah_bayar' => $parsed['nominal'], // Simpan nominal asli tanpa dipotong!
                            'metode' => $parsed['metode'],
                            'tanggal_bayar' => $jatuhTempo,
                            'catatan' => $catatan,
                            'dicatat_oleh' => $adminId,
                        ]);
                        $stat['pembayaran']++;
                    }
                }
            }
        } finally {
            fclose($handle);
        }
    }

    private function kumpulkanFileCsv(string $target): array
    {
        if (is_file($target)) {
            return [$target];
        }

        if (! is_dir($target)) {
            return [];
        }

        $files = glob(rtrim($target, '/') . '/*.csv') ?: [];
        natsort($files); // Urutkan 1_..., 2_..., ..., 9_...

        return array_values($files);
    }

    /**
     * Memecah nama file seperti "1_KarangPakis2026-5.csv"
     * menjadi alamat "Karang Pakis", tahun 2026, siklus 5.
     */
    private function parseNamaFile(string $fileName): ?array
    {
        if (! preg_match('/^\d+_([A-Za-z\s]+?)(\d{4})-(\d{1,2})\.csv$/i', $fileName, $m)) {
            return null;
        }

        $siklus = (int) $m[3];
        if (! in_array($siklus, [5, 21], true)) {
            return null;
        }

        // Ubah CamelCase: "KarangPakis" -> "Karang Pakis", "MojoKambang" -> "Mojo Kambang"
        $alamat = trim(preg_replace('/(?<!^)([A-Z])/', ' $1', trim($m[1])));

        return [
            'alamat' => $alamat,
            'tahun' => (int) $m[2],
            'siklus' => $siklus,
        ];
    }

    private function normalisasiKecepatan(string $mbpsRaw): string
    {
        $clean = strtolower(str_replace(['mbps', ' '], '', trim($mbpsRaw)));
        $clean = str_replace('-', '/', $clean);

        return $clean !== '' ? $clean : 'umum';
    }

    private function parsePembayaranSel(string $isi, int $bulanan): array
    {
        $lower = strtolower(trim($isi));
        $metode = (str_contains($lower, 'tf') || str_contains($lower, 'transfer'))
            ? 'transfer'
            : 'tunai';

        // "130,000" -> 130000
        $angka = (int) preg_replace('/[^0-9]/', '', $isi);
        if ($angka > 0) {
            return ['nominal' => $angka, 'metode' => $metode];
        }

        if (in_array($lower, ['lunas', 'tf', 'transfer', 'tunai', 'v', 'ok', 'ya'], true)) {
            return ['nominal' => $bulanan, 'metode' => $metode];
        }

        return ['nominal' => 0, 'metode' => $metode];
    }
}
