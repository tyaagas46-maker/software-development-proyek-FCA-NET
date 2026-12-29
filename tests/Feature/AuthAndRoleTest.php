<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    private function buatPaket(): Paket
    {
        return Paket::create([
            'nama_paket' => 'Paket 25/35 Mbps',
            'kecepatan_mbps' => '25/35',
            'tarif_standar' => 130000,
        ]);
    }

    public function test_role_middleware_blocks_wrong_role(): void
    {
        $admin = User::create([
            'nama' => 'Admin',
            'username' => 'admin',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);

        $pelangganUser = User::create([
            'nama' => 'Pelanggan',
            'username' => '081234567800',
            'password' => Hash::make('secret123'),
            'role' => 'pelanggan',
        ]);

        $this->actingAs($pelangganUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('pelanggan.dashboard'))
            ->assertForbidden();
    }

    public function test_registrasi_ditolak_tanpa_kode_aktivasi_valid(): void
    {
        $paket = $this->buatPaket();
        Pelanggan::create([
            'nama' => 'Budi Asli',
            'no_hp' => '081299990001',
            'alamat' => 'Karang Pakis',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
            'kode_aktivasi' => 'ABC234',
        ]);

        $this->post(route('register.process'), [
            'no_hp' => '081299990001',
            'kode_aktivasi' => 'SALAH1',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['no_hp' => 'Nomor HP atau kode aktivasi tidak valid.']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['username' => '081299990001']);
    }

    public function test_registrasi_valid_menggunakan_nama_pelanggan_dan_menghanguskan_kode(): void
    {
        $paket = $this->buatPaket();
        $pelanggan = Pelanggan::create([
            'nama' => 'Siti Resmi',
            'no_hp' => '081299990002',
            'alamat' => 'Dayu',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 21,
            'kode_aktivasi' => 'XYZ789',
        ]);

        $this->post(route('register.process'), [
            'nama' => 'Nama Palsu',
            'no_hp' => '+62812-9999-0002',
            'kode_aktivasi' => 'xyz789',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('pelanggan.dashboard'));

        $this->assertAuthenticated();
        $pelanggan->refresh();

        $this->assertNotNull($pelanggan->id_user);
        $this->assertNull($pelanggan->kode_aktivasi);
        $this->assertSame('Siti Resmi', $pelanggan->user->nama);
        $this->assertSame('081299990002', $pelanggan->user->username);
    }

    public function test_registrasi_ditolak_untuk_pelanggan_nonaktif_atau_sudah_terdaftar(): void
    {
        $paket = $this->buatPaket();
        Pelanggan::create([
            'nama' => 'Nonaktif',
            'no_hp' => '081299990003',
            'alamat' => 'Norjo',
            'id_paket' => $paket->id,
            'status' => 'nonaktif',
            'siklus_tagihan' => 5,
            'kode_aktivasi' => 'NON123',
        ]);

        $this->post(route('register.process'), [
            'no_hp' => '081299990003',
            'kode_aktivasi' => 'NON123',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['no_hp' => 'Nomor HP atau kode aktivasi tidak valid.']);

        $this->assertGuest();

        $existingUser = User::create([
            'nama' => 'Sudah Ada',
            'username' => '081299990004',
            'password' => Hash::make('secret123'),
            'role' => 'pelanggan',
        ]);

        Pelanggan::create([
            'id_user' => $existingUser->id,
            'nama' => 'Sudah Ada',
            'no_hp' => '081299990004',
            'alamat' => 'Norjo',
            'id_paket' => $paket->id,
            'status' => 'aktif',
            'siklus_tagihan' => 5,
            'kode_aktivasi' => 'DUP123',
        ]);

        $this->post(route('register.process'), [
            'no_hp' => '081299990004',
            'kode_aktivasi' => 'DUP123',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['no_hp' => 'Nomor HP atau kode aktivasi tidak valid.']);

        $this->assertGuest();
    }
}
