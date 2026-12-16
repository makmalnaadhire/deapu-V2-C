<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_peneliti_dan_pengelola_aktif_dapat_masuk_dan_mengakses_dasbor(): void
    {
        $peneliti = User::factory()->peneliti()->create();
        $pengelola = User::factory()->pengelola()->create();

        $this->post('/login', [
            'email' => $peneliti->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->actingAs($peneliti)->get('/dashboard')->assertOk();

        $this->post('/logout');

        $this->post('/login', [
            'email' => $pengelola->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->actingAs($pengelola)->get('/dashboard')->assertOk();
    }

    public function test_akun_nonaktif_ditolak_saat_login(): void
    {
        $inactiveUser = User::factory()->pengelola()->inactive()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_akun_nonaktif_dikeluarkan_otomatis_saat_mengakses_rute_terlindungi(): void
    {
        $inactiveUser = User::factory()->pengelola()->inactive()->create();

        $response = $this->actingAs($inactiveUser)->get('/dashboard');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_pengelola_mendapat_http_403_saat_mengakses_pengguna_dan_kelola_situs(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $targetUser = User::factory()->pengelola()->create();

        $this->actingAs($pengelola)->get('/pengguna')->assertForbidden();
        $this->actingAs($pengelola)->get('/pengguna/tambah')->assertForbidden();
        $this->actingAs($pengelola)->post('/pengguna', [
            'name' => 'Pengelola Ilegal',
            'email' => 'ilegal@deapu.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_PENGELOLA,
        ])->assertForbidden();
        $this->actingAs($pengelola)->patch(route('pengguna.toggle-status', $targetUser))->assertForbidden();
        $this->actingAs($pengelola)->delete(route('pengguna.destroy', $targetUser))->assertForbidden();

        $this->actingAs($pengelola)->get('/kelola/situs')->assertForbidden();
        $this->actingAs($pengelola)->get('/kelola/wilayah')->assertForbidden();
        $this->actingAs($pengelola)->get('/kelola/instansi')->assertForbidden();
        $this->actingAs($pengelola)->get('/kelola/halaman')->assertForbidden();
        $this->actingAs($pengelola)->get('/impor/audit')->assertForbidden();
        $this->actingAs($pengelola)->get('/impor/lighthouse')->assertForbidden();
        $this->actingAs($pengelola)->get('/impor/survei')->assertForbidden();
        $this->actingAs($pengelola)->get('/snapshot')->assertForbidden();
        $this->actingAs($pengelola)->post('/snapshot', ['nama' => 'Ilegal'])->assertForbidden();
        $this->actingAs($pengelola)->get('/verifikasi')->assertForbidden();
        $this->actingAs($pengelola)->post('/verifikasi/sampel')->assertForbidden();
        $this->actingAs($pengelola)->get('/statistik')->assertForbidden();
        $this->actingAs($pengelola)->get('/statistik/ekspor-spss')->assertForbidden();

        // Rute baca bersama tetap dapat diakses pengelola
        $this->actingAs($pengelola)->get('/prioritas')->assertOk();
        $this->actingAs($pengelola)->get('/simulasi')->assertOk();
        $this->actingAs($pengelola)->get('/laporan')->assertOk();
        $this->actingAs($pengelola)->get('/metodologi')->assertOk();
    }

    public function test_peneliti_dapat_mengakses_pengguna_dan_kelola_situs(): void
    {
        $peneliti = User::factory()->peneliti()->create();

        $this->actingAs($peneliti)->get('/pengguna')->assertOk();
        $this->actingAs($peneliti)->get('/pengguna/tambah')->assertOk();
        $this->actingAs($peneliti)->get('/kelola/situs')->assertOk();
        $this->actingAs($peneliti)->get('/kelola/wilayah')->assertOk();
        $this->actingAs($peneliti)->get('/kelola/instansi')->assertOk();
        $this->actingAs($peneliti)->get('/kelola/halaman')->assertOk();
        $this->actingAs($peneliti)->get('/impor/audit')->assertOk();
        $this->actingAs($peneliti)->get('/impor/lighthouse')->assertOk();
        $this->actingAs($peneliti)->get('/impor/survei')->assertOk();
        $this->actingAs($peneliti)->get('/verifikasi')->assertOk();
        $this->actingAs($peneliti)->get('/statistik')->assertOk();
        $this->actingAs($peneliti)->get('/snapshot')->assertOk();
        $this->actingAs($peneliti)->get('/laporan')->assertOk();
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/pengguna')->assertRedirect(route('login'));
        $this->get('/kelola/situs')->assertRedirect(route('login'));
    }
}
