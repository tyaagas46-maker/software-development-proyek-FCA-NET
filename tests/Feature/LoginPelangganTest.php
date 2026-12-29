<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPelangganTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_demo_pelanggan_terhubung_dengan_data_pelanggan(): void
    {
        $this->seed();

        $response = $this->post('/login', [
            'username' => '081234567890',
            'password' => '12345678',
        ]);

        $response->assertRedirect(route('pelanggan.dashboard'));
        $this->assertAuthenticated();

        $dashboard = $this->get(route('pelanggan.dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee('Pelanggan Uji Coba');
        $dashboard->assertDontSee('belum terhubung dengan data pelanggan FCA Net');
    }
}
