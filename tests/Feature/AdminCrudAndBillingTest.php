<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\TagihanGeneratorService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCrudAndBillingTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'nama' => 'Admin FCA',
            'username' => 'admin',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
    }

    private function buatPaket(): Paket
    {
        return Paket::create([
            'nama_paket' => 'Paket 25/35 Mbps',
            'kecepatan_mbps' => '25/35',
            'tarif_standar' => 130000,
        ]);
    }

    public function test_crud_paket_dan_cegah_hapus_jika_dipakai(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('admin.paket.store'), [
                'nama_paket' => 'Paket Hemat',
                'kecepatan_mbps' => '15/25',
                'tarif_standar' => 100000,
            ])
            ->assertRedirect(route('admin.paket.index'));

        $paket = Paket::where('kecepatan_mbps', '15/25')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.paket.update', $paket), [
                'nama_paket' => 'Paket Hemat Plus',
                'kecepatan_mbps' => '15/25',
                'tarif_standar' => 110000,
            ])
            ->assertRedirect(route('admin.paket.index'));

        $this->assertDatabaseHas('paket', ['id' => $paket->id, 'tarif_standar' => 110000]);

        Pelanggan::create([
            'nama' => 'Pelanggan Paket',
            'no_hp' => null,
            'alamat' => 'Karang Pakis',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.paket.destroy', $paket))
            ->assertRedirect(route('admin.paket.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('paket', ['id' => $paket->id]);
    }

    public function test_kode_aktivasi_tidak_ditampilkan_untuk_pelanggan_nonaktif_atau_tanpa_nomor_hp(): void
    {
        $admin = $this->buatAdmin();
        $paket = $this->buatPaket();

        Pelanggan::create([
            'nama' => 'Pelanggan Nonaktif',
            'no_hp' => '081210001111',
            'alamat' => 'Dayu',
            'id_paket' => $paket->id,
            'status' => 'nonaktif',
            'siklus_tagihan' => 5,
            'kode_aktivasi' => 'NON234',
        ]);

        Pelanggan::create([
            'nama' => 'Pelanggan Tanpa HP',
            'no_hp' => null,
            'alamat' => 'Dayu',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
            'kode_aktivasi' => 'TNP234',
        ]);

        Pelanggan::create([
            'nama' => 'Pelanggan Siap Daftar',
            'no_hp' => '081210002222',
            'alamat' => 'Dayu',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
            'kode_aktivasi' => 'SIAP23',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pelanggan.index'))
            ->assertOk()
            ->assertDontSee('Kode: NON234')
            ->assertDontSee('Kode: TNP234')
            ->assertSee('Kode: SIAP23');
    }

    public function test_pelanggan_no_hp_nullable_dan_wajib_jika_punya_akun(): void
    {
        $admin = $this->buatAdmin();
        $paket = $this->buatPaket();

        // Create tanpa no_hp berhasil
        $this->actingAs($admin)
            ->post(route('admin.pelanggan.store'), [
                'nama' => 'Impor Tanpa HP',
                'no_hp' => '',
                'alamat' => 'Sanggrahan',
                'id_paket' => $paket->id,
                'status' => 'aktif',
                'siklus_tagihan' => 5,
            ])
            ->assertRedirect(route('admin.pelanggan.index'));

        $tanpaHp = Pelanggan::where('nama', 'Impor Tanpa HP')->firstOrFail();
        $this->assertNull($tanpaHp->no_hp);
        $this->assertNotNull($tanpaHp->kode_aktivasi);

        // Update tanpa no_hp tetap berhasil untuk pelanggan belum punya akun
        $this->actingAs($admin)
            ->put(route('admin.pelanggan.update', $tanpaHp), [
                'nama' => 'Impor Tanpa HP Revisi',
                'no_hp' => '',
                'alamat' => 'Sanggrahan Lor',
                'id_paket' => $paket->id,
                'status' => 'aktif',
                'siklus_tagihan' => 21,
            ])
            ->assertRedirect(route('admin.pelanggan.index'));

        $this->assertDatabaseHas('pelanggan', ['id' => $tanpaHp->id, 'nama' => 'Impor Tanpa HP Revisi', 'no_hp' => null]);

        // Pelanggan yang sudah punya akun portal tidak boleh dikosongkan no_hp-nya
        $user = User::create([
            'nama' => 'User Portal',
            'username' => '081200001111',
            'password' => Hash::make('password'),
            'role' => 'pelanggan',
        ]);
        $punyaAkun = Pelanggan::create([
            'id_user' => $user->id,
            'nama' => 'User Portal',
            'no_hp' => '081200001111',
            'alamat' => 'Dayu',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.pelanggan.update', $punyaAkun), [
                'nama' => 'User Portal Baru',
                'no_hp' => '',
                'alamat' => 'Dayu',
                'id_paket' => $paket->id,
                'status' => 'aktif',
                'siklus_tagihan' => 5,
            ])
            ->assertSessionHasErrors('no_hp');

        $this->assertSame('081200001111', $user->fresh()->username);
    }

    public function test_generate_tagihan_flash_label_bulan_dan_tampilan_lebih_bayar(): void
    {
        $admin = $this->buatAdmin();
        $paket = $this->buatPaket();
        $user = User::create([
            'nama' => 'Pelanggan Lebih Bayar',
            'username' => '081233330000',
            'password' => Hash::make('password'),
            'role' => 'pelanggan',
        ]);
        $pelanggan = Pelanggan::create([
            'id_user' => $user->id,
            'nama' => 'Pelanggan Lebih Bayar',
            'no_hp' => '081233330000',
            'alamat' => 'Dayu',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tagihan.generate'), ['periode' => '2026-12'])
            ->assertRedirect(route('admin.tagihan.index', ['periode' => '2026-12']))
            ->assertSessionHas('success', 'Tagihan periode Desember 2026 berhasil dibuat: 1 tagihan baru, 0 dilewati karena sudah ada.');

        $tagihan = Tagihan::where('id_pelanggan', $pelanggan->id)->where('periode', '2026-12')->firstOrFail();

        Pembayaran::create([
            'id_tagihan' => $tagihan->id,
            'jumlah_bayar' => 150000,
            'metode' => 'tunai',
            'tanggal_bayar' => now()->toDateString(),
            'dicatat_oleh' => $admin->id,
        ]);

        $this->actingAs($user)
            ->get(route('pelanggan.tagihan.show', $tagihan))
            ->assertOk()
            ->assertSee('Lebih bayar: Rp20.000');
    }

    public function test_generate_tagihan_idempotent_dan_pembayaran_batal(): void
    {
        $admin = $this->buatAdmin();
        $paket = $this->buatPaket();
        $pelanggan = Pelanggan::create([
            'nama' => 'Budi',
            'no_hp' => '081233334444',
            'alamat' => 'Dayu',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
        ]);

        $generator = app(TagihanGeneratorService::class);
        $hasil1 = $generator->generateUntukPeriode('2026-12');
        $hasil2 = $generator->generateUntukPeriode('2026-12');

        $this->assertSame(1, $hasil1['dibuat']);
        $this->assertSame(0, $hasil2['dibuat']);
        $this->assertSame(1, $hasil2['dilewati']);

        $tagihan = Tagihan::where('id_pelanggan', $pelanggan->id)->firstOrFail();

        // Bayar penuh
        $this->actingAs($admin)
            ->post(route('admin.pembayaran.store', $tagihan), [
                'jumlah_bayar' => 130000,
                'metode' => 'tunai',
                'tanggal_bayar' => now()->toDateString(),
            ])
            ->assertRedirect(route('admin.tagihan.show', $tagihan));

        $this->assertSame('lunas', $tagihan->fresh()->status_kode);

        // Batalkan pembayaran
        $bayar = Pembayaran::where('id_tagihan', $tagihan->id)->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.batal', $bayar), [
                'alasan_batal' => 'Salah catat nominal',
            ])
            ->assertRedirect(route('admin.tagihan.show', $tagihan));

        $this->assertTrue($bayar->fresh()->isDibatalkan());
        $this->assertSame(0, $tagihan->fresh()->total_terbayar);
    }

    public function test_isolasi_akses_tagihan_antar_pelanggan(): void
    {
        $paket = $this->buatPaket();
        $userA = User::create(['nama' => 'A', 'username' => '081111111111', 'password' => Hash::make('x'), 'role' => 'pelanggan']);
        $userB = User::create(['nama' => 'B', 'username' => '082222222222', 'password' => Hash::make('x'), 'role' => 'pelanggan']);

        $pelA = Pelanggan::create(['id_user' => $userA->id, 'nama' => 'A', 'no_hp' => '081111111111', 'alamat' => 'D1', 'id_paket' => $paket->id, 'status' => 'aktif', 'siklus_tagihan' => 5]);
        Pelanggan::create(['id_user' => $userB->id, 'nama' => 'B', 'no_hp' => '082222222222', 'alamat' => 'D2', 'id_paket' => $paket->id, 'status' => 'aktif', 'siklus_tagihan' => 5]);

        $tagihanA = Tagihan::create([
            'id_pelanggan' => $pelA->id,
            'periode' => '2026-12',
            'jumlah_tagihan' => 130000,
            'jatuh_tempo' => '2026-12-05',
        ]);

        $this->actingAs($userB)
            ->get(route('pelanggan.tagihan.show', $tagihanA))
            ->assertForbidden();

        $this->actingAs($userA)
            ->get(route('pelanggan.tagihan.show', $tagihanA))
            ->assertOk();
    }

    public function test_dashboard_link_pengingat_dan_date_overflow_pelanggan(): void
    {
        $admin = $this->buatAdmin();
        $paket = $this->buatPaket();
        $pel = Pelanggan::create([
            'nama' => 'Pelanggan Uji',
            'no_hp' => '081255556666',
            'alamat' => 'Dayu',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
        ]);

        Tagihan::create([
            'id_pelanggan' => $pel->id,
            'periode' => '2026-01',
            'jumlah_tagihan' => 130000,
            'jatuh_tempo' => '2026-01-05',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('status=menunggak&amp;periode=', false);

        // Date overflow: 2027-03-31 dikurangi 11 bulan dari awal bulan harus 2026-04 (bukan 2026-05)
        Carbon::setTestNow('2027-03-31 10:00:00');
        try {
            $userPel = User::create(['nama' => 'Uji Overflow', 'username' => '081255556667', 'password' => Hash::make('x'), 'role' => 'pelanggan']);
            $pelOverflow = Pelanggan::create(['id_user' => $userPel->id, 'nama' => 'Uji Overflow', 'no_hp' => '081255556667', 'alamat' => 'Dayu', 'id_paket' => $paket->id, 'status' => 'aktif', 'siklus_tagihan' => 5]);
            Tagihan::create(['id_pelanggan' => $pelOverflow->id, 'periode' => '2026-04', 'jumlah_tagihan' => 130000, 'jatuh_tempo' => '2026-04-05']);

            $this->actingAs($userPel)
                ->get(route('pelanggan.dashboard'))
                ->assertOk()
                ->assertSee('April 2026');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pengingat_json_dan_export_csv_aman(): void
    {
        $admin = $this->buatAdmin();
        $paket = $this->buatPaket();

        $tanpaHp = Pelanggan::create([
            'nama' => '=SUM(1+1)',
            'no_hp' => null,
            'alamat' => 'Karang Pakis',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
        ]);
        $denganHp = Pelanggan::create([
            'nama' => 'Aman Pelanggan',
            'no_hp' => '081234567899',
            'alamat' => 'Dayu',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 21,
        ]);

        $tTanpaHp = Tagihan::create(['id_pelanggan' => $tanpaHp->id, 'periode' => now()->format('Y-m'), 'jumlah_tagihan' => 130000, 'jatuh_tempo' => now()->toDateString()]);
        $tDenganHp = Tagihan::create(['id_pelanggan' => $denganHp->id, 'periode' => now()->format('Y-m'), 'jumlah_tagihan' => 130000, 'jatuh_tempo' => now()->toDateString()]);

        $this->actingAs($admin)
            ->postJson(route('admin.pengingat.kirim', $tTanpaHp))
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $this->actingAs($admin)
            ->postJson(route('admin.pengingat.kirim', $tDenganHp))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('pengingat', ['id_tagihan' => $tDenganHp->id]);

        // Export matriks menghormati filter dan menetralkan formula injection + menjaga 0 di depan no_hp
        $csvResponse = $this->actingAs($admin)->get(route('admin.laporan.export-matriks', [
            'tahun' => now()->year,
            'siklus_tagihan' => 5,
        ]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=SUM(1+1)", $csvContent);
        $this->assertStringNotContainsString('Aman Pelanggan', $csvContent);

        $csvAll = $this->actingAs($admin)->get(route('admin.laporan.export-matriks', [
            'tahun' => now()->year,
        ]))->streamedContent();
        $this->assertStringContainsString('=""081234567899""', $csvAll);
    }
}
