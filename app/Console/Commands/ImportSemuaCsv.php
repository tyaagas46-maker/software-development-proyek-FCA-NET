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
            'pelanggan_nonaktif' => 0,
            'paket_baru' => 0,
            'tagihan' => 0,
            'pembayaran' => 0,
            'rapel_dialokasikan' => 0,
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
                    ['Pelanggan berstatus nonaktif (PTS/putus)', $totalStat['pelanggan_nonaktif']],
                    ['Paket baru otomatis dibuat', $totalStat['paket_baru']],
                    ['Tagihan baru dibuat', $totalStat['tagihan']],
                    ['Pembayaran dicatat', $totalStat['pembayaran']],
                    ['Bulan rapel dialokasikan otomatis', $totalStat['rapel_dialokasikan']],
                    ['Kasus kurang bayar', $totalStat['kurang_bayar']],
                    ['Kasus bayar > bulanan (cek manual)', $totalStat['lebih_bayar']],
                    ['Baris/file dilewati', $totalStat['dilewati']],
                ]
            );

            if (! empty($catatanCekManual)) {
                $this->warn("\nDaftar catatan untuk dicek manual (bayar lebih / teks tidak dikenal / nama duplikat / tarif inferensi):");
                foreach (array_slice($catatanCekManual, 0, 40) as $pesan) {
                    $this->line(" - {$pesan}");
                }
                if (count($catatanCekManual) > 40) {
                    $this->line(' ... dan ' . (count($catatanCekManual) - 40) . ' catatan lainnya.');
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

            $header = fgetcsv($handle, 0, $delimiter, escape: '\\');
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

            while (($cols = fgetcsv($handle, 0, $delimiter, escape: '\\')) !== false) {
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

                if ($nama === '') {
                    $this->warn("  [{$fileName} baris {$barisKe}] Dilewati (nama kosong).");
                    $stat['dilewati']++;
                    continue;
                }

                // Lewati baris yang diberi tanda (dicoret)
                if (str_contains(strtolower($nama), 'dicoret')) {
                    $this->warn("  [{$fileName} baris {$barisKe}] Dilewati (baris dicoret: '{$nama}').");
                    $stat['dilewati']++;
                    continue;
                }

                // Parse seluruh sel bulan terlebih dahulu
                $selBulan = [];
                $nominalList = [];
                $bulanPutus = null;

                foreach ($this->kolomBulan as $angkaBulan => $namaKolom) {
                    if (! array_key_exists($namaKolom, $row)) {
                        continue;
                    }

                    $isi = trim((string) $row[$namaKolom]);
                    $parsed = $this->klasifikasiSel($isi);
                    $selBulan[$angkaBulan] = $parsed;

                    if ($parsed['tipe'] === 'nominal' && $parsed['nominal'] >= 1000) {
                        $nominalList[] = $parsed['nominal'];
                    }

                    if ($parsed['tipe'] === 'putus' && $bulanPutus === null) {
                        $bulanPutus = $angkaBulan;
                    }
                }

                // Hitung tarif bulanan (atau inferensi dari kolom Jan..Des jika kolom Bulanan kosong)
                $bulanan = $this->parseNominalUang((string) $row['bulanan']);
                if ($bulanan <= 0) {
                    $bulanan = $this->inferensiBulanan($nominalList);
                    if ($bulanan > 0) {
                        $catatanCekManual[] = "[{$fileName} baris {$barisKe}] {$nama}: kolom Bulanan kosong, diinferensi Rp" . number_format($bulanan, 0, ',', '.') . ' dari riwayat bulan';
                    }
                }

                if ($bulanan <= 0) {
                    $this->warn("  [{$fileName} baris {$barisKe}] Dilewati ({$nama}: bulanan kosong & tidak ada nominal pembayaran).");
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
                        'nama_paket' => $kecepatan === 'umum' ? 'Paket Umum (Belum Diisi)' : "Paket {$kecepatan} Mbps",
                        'kecepatan_mbps' => $kecepatan,
                        'tarif_standar' => $tarifStandar,
                    ]);
                    $stat['paket_baru']++;
                }

                $tarifKhusus = $bulanan !== (int) $paket->tarif_standar ? $bulanan : null;
                $statusPelanggan = $bulanPutus !== null ? 'nonaktif' : 'aktif';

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
                        'status' => $statusPelanggan,
                    ]
                );
                $stat['pelanggan']++;
                if ($statusPelanggan === 'nonaktif') {
                    $stat['pelanggan_nonaktif']++;
                }

                // Susun alokasi pembayaran (termasuk pembagian rapel multi-bulan)
                $alokasiBayar = [];
                foreach ($selBulan as $angkaBulan => $parsed) {
                    if ($bulanPutus !== null && $angkaBulan >= $bulanPutus) {
                        continue;
                    }

                    $periode = sprintf('%04d-%02d', $meta['tahun'], $angkaBulan);

                    if ($parsed['tipe'] === 'teks_manual') {
                        $catatanCekManual[] = "[{$fileName}] {$nama} ({$periode}): teks tidak dikenali '{$parsed['raw']}'";
                        continue;
                    }

                    if ($parsed['tipe'] === 'centang') {
                        $alokasiBayar[$angkaBulan] = [
                            'nominal' => $bulanan,
                            'metode' => $parsed['metode'],
                            'catatan' => "Impor dari {$fileName}",
                            'cek_lebih' => false,
                            'cek_kurang' => false,
                        ];
                        continue;
                    }

                    if ($parsed['tipe'] !== 'nominal') {
                        continue;
                    }

                    $nominal = $parsed['nominal'];

                    // Cek pembayaran rapel exact multiple (mis. Guntur: Mar kosong, Apr 140.000 dengan tarif 70.000)
                    if ($nominal > $bulanan && $nominal % $bulanan === 0) {
                        $jumlahBulanRapel = intdiv($nominal, $bulanan);
                        $targetBulanSebelumnya = [];

                        for ($prev = $angkaBulan - 1; $prev >= 1 && count($targetBulanSebelumnya) < ($jumlahBulanRapel - 1); $prev--) {
                            if (! isset($selBulan[$prev])) {
                                break;
                            }
                            if ($selBulan[$prev]['tipe'] !== 'kosong' || isset($alokasiBayar[$prev])) {
                                break;
                            }
                            $targetBulanSebelumnya[] = $prev;
                        }

                        if (count($targetBulanSebelumnya) === ($jumlahBulanRapel - 1)) {
                            foreach ($targetBulanSebelumnya as $prevBulan) {
                                $alokasiBayar[$prevBulan] = [
                                    'nominal' => $bulanan,
                                    'metode' => $parsed['metode'],
                                    'catatan' => "Impor rapel dari {$fileName} (dibayar di {$periode})",
                                    'cek_lebih' => false,
                                    'cek_kurang' => false,
                                ];
                                $stat['rapel_dialokasikan']++;
                            }

                            $alokasiBayar[$angkaBulan] = [
                                'nominal' => $bulanan,
                                'metode' => $parsed['metode'],
                                'catatan' => "Impor rapel {$jumlahBulanRapel} bln dari {$fileName}",
                                'cek_lebih' => false,
                                'cek_kurang' => false,
                            ];
                            continue;
                        }
                    }

                    $alokasiBayar[$angkaBulan] = [
                        'nominal' => $nominal,
                        'metode' => $parsed['metode'],
                        'catatan' => "Impor dari {$fileName}",
                        'cek_lebih' => $nominal > $bulanan,
                        'cek_kurang' => $nominal < $bulanan,
                    ];
                }

                // Simpan tagihan dan pembayaran per bulan (berhenti sebelum bulan PTS/putus)
                foreach ($selBulan as $angkaBulan => $parsed) {
                    if ($bulanPutus !== null && $angkaBulan >= $bulanPutus) {
                        continue;
                    }

                    if ($parsed['tipe'] === 'skip') {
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

                    if (! isset($alokasiBayar[$angkaBulan])) {
                        continue;
                    }

                    // Gunakan pembayaran() (bukan pembayaranAktif()) agar pembayaran yang sengaja dibatalkan admin tidak hidup lagi saat re-run
                    if ($tagihan->pembayaran()->exists()) {
                        continue;
                    }

                    $infoBayar = $alokasiBayar[$angkaBulan];
                    $catatan = $infoBayar['catatan'];

                    if ($infoBayar['cek_lebih']) {
                        $selisih = $infoBayar['nominal'] - $bulanan;
                        $catatan .= ' [Bayar lebih Rp' . number_format($selisih, 0, ',', '.') . ' dari tarif bulanan]';
                        $stat['lebih_bayar']++;
                        $catatanCekManual[] = "[{$fileName}] {$nama} ({$periode}): bayar Rp"
                            . number_format($infoBayar['nominal'], 0, ',', '.')
                            . ' > bulanan Rp' . number_format($bulanan, 0, ',', '.');
                    } elseif ($infoBayar['cek_kurang']) {
                        $stat['kurang_bayar']++;
                    }

                    Pembayaran::create([
                        'id_tagihan' => $tagihan->id,
                        'jumlah_bayar' => $infoBayar['nominal'],
                        'metode' => $infoBayar['metode'],
                        'tanggal_bayar' => $jatuhTempo,
                        'catatan' => $catatan,
                        'dicatat_oleh' => $adminId,
                    ]);
                    $stat['pembayaran']++;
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
        natsort($files);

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

    /**
     * Mengklasifikasikan isi sel bulan secara ketat agar teks seperti "Lunas 6 bln"
     * atau "tgl 21" tidak salah dibaca sebagai nominal Rp6 atau Rp21.
     *
     * @return array{tipe: string, nominal: int, metode: string, raw: string}
     */
    private function klasifikasiSel(string $isi): array
    {
        $raw = trim($isi);
        $lower = mb_strtolower($raw);
        $metode = (str_contains($lower, 'tf') || str_contains($lower, 'transfer'))
            ? 'transfer'
            : 'tunai';

        if ($raw === '') {
            return ['tipe' => 'kosong', 'nominal' => 0, 'metode' => $metode, 'raw' => $raw];
        }

        if (in_array($lower, ['-', 'skip', 'x', 'belum_pasang'], true)) {
            return ['tipe' => 'skip', 'nominal' => 0, 'metode' => $metode, 'raw' => $raw];
        }

        if (in_array($lower, ['pts', 'putus'], true)) {
            return ['tipe' => 'putus', 'nominal' => 0, 'metode' => $metode, 'raw' => $raw];
        }

        if (in_array($lower, ['lunas', 'tf', 'transfer', 'tunai', 'v', 'ok', 'ya', '✓', '✔', '☑'], true)) {
            return ['tipe' => 'centang', 'nominal' => 0, 'metode' => $metode, 'raw' => $raw];
        }

        $nominal = $this->parseNominalUang($raw);
        if ($nominal > 0) {
            return ['tipe' => 'nominal', 'nominal' => $nominal, 'metode' => $metode, 'raw' => $raw];
        }

        return ['tipe' => 'teks_manual', 'nominal' => 0, 'metode' => $metode, 'raw' => $raw];
    }

    /**
     * Hanya menerima format angka uang yang sah (opsional prefiks Rp dan label tf/transfer/tunai/lunas).
     */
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

    /**
     * Menginferensi tarif bulanan dari modus (nilai tersering) pembayaran Jan..Des.
     * Jika seri, pilih nominal terkecil agar pembayaran rapel tidak terpilih.
     */
    private function inferensiBulanan(array $nominalList): int
    {
        if (empty($nominalList)) {
            return 0;
        }

        $frekuensi = array_count_values($nominalList);
        $terbanyak = max($frekuensi);
        $kandidat = array_keys(array_filter($frekuensi, fn ($count) => $count === $terbanyak));

        return (int) min($kandidat);
    }
}
