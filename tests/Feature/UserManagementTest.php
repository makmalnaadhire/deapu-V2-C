<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Region;
use App\Models\User;
use App\Models\Website;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_peneliti_dapat_melakukan_crud_akun_pengelola(): void
    {
        $peneliti = User::factory()->peneliti()->create();

        $this->actingAs($peneliti)
            ->post(route('pengguna.store'), [
                'name' => 'Pengelola Baru PPU',
                'email' => 'pengelola.ppu@deapu.id',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'role' => User::ROLE_PENGELOLA,
                'is_active' => '1',
            ])
            ->assertRedirect(route('pengguna.index'));

        $created = User::where('email', 'pengelola.ppu@deapu.id')->first();
        $this->assertNotNull($created);
        $this->assertSame(User::ROLE_PENGELOLA, $created->role);
        $this->assertTrue($created->is_active);

        $this->actingAs($peneliti)
            ->put(route('pengguna.update', $created), [
                'name' => 'Pengelola PPU Diperbarui',
                'email' => 'pengelola.ppu@deapu.id',
                'role' => User::ROLE_PENGELOLA,
                'is_active' => '1',
            ])
            ->assertRedirect(route('pengguna.index'));

        $this->assertSame('Pengelola PPU Diperbarui', $created->fresh()->name);

        $this->actingAs($peneliti)
            ->patch(route('pengguna.toggle-status', $created))
            ->assertRedirect(route('pengguna.index'));

        $this->assertFalse($created->fresh()->is_active);

        $this->actingAs($peneliti)
            ->delete(route('pengguna.destroy', $created))
            ->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_peneliti_tidak_dapat_menonaktifkan_atau_menghapus_akun_sendiri(): void
    {
        $peneliti = User::factory()->peneliti()->create();

        $this->actingAs($peneliti)
            ->patch(route('pengguna.toggle-status', $peneliti))
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHasErrors('pengguna');

        $this->assertTrue($peneliti->fresh()->is_active);

        $this->actingAs($peneliti)
            ->delete(route('pengguna.destroy', $peneliti))
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHasErrors('pengguna');

        $this->assertDatabaseHas('users', ['id' => $peneliti->id]);
    }

    public function test_seeder_mengisi_akun_wilayah_dan_situs_dummy_sesuai_spesifikasi(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'peneliti@deapu.id',
            'role' => User::ROLE_PENELITI,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'pengelola@deapu.id',
            'role' => User::ROLE_PENGELOLA,
            'is_active' => true,
        ]);

        $this->assertSame(4, Region::count());
        $this->assertEqualsCanonicalizing(
            ['PPU', 'KUKAR', 'BPN', 'SMD'],
            Region::pluck('kode')->all()
        );

        $this->assertSame(4, Website::where('jenis', 'portal_utama')->where('disurvei', true)->where('status', 'aktif')->count());
        $this->assertSame(4, Website::whereNotNull('survey_token')->count());
        $this->assertSame(8, Website::where('jenis', 'perangkat_daerah')->where('disurvei', false)->where('status', 'aktif')->count());
        $this->assertSame(1, Website::where('status', 'gagal_dimuat')->count());
        $this->assertSame(13, Website::count());
        $this->assertSame(65, Page::count());

        Website::withCount('pages')->get()->each(function (Website $website) {
            $this->assertSame(5, $website->pages_count);
            $this->assertSame(1, $website->pages()->where('tipe', 'beranda')->count());
            $this->assertSame(4, $website->pages()->where('tipe', 'layanan')->count());
        });
    }

    public function test_form_kata_sandi_baru_punya_tombol_tampilkan_kata_sandi(): void
    {
        $peneliti = User::factory()->peneliti()->create();
        $pengelola = User::factory()->pengelola()->create();

        $halaman = [
            'reset' => (string) $this->get(route('password.reset', ['token' => 'uji']))->assertOk()->getContent(),
            'tambah' => (string) $this->actingAs($peneliti)->get(route('pengguna.create'))->assertOk()->getContent(),
            'ubah' => (string) $this->actingAs($peneliti)->get(route('pengguna.edit', $pengelola))->assertOk()->getContent(),
        ];

        foreach ($halaman as $nama => $html) {
            foreach (['password', 'password_confirmation'] as $kolom) {
                $this->assertMatchesRegularExpression('/<input[^>]*type="password"[^>]*\bid="'.$kolom.'"|<input[^>]*\bid="'.$kolom.'"[^>]*type="password"/', $html, "Kolom {$kolom} hilang di {$nama}.");
                $this->assertStringContainsString('name="'.$kolom.'"', $html);
                $this->assertStringContainsString('aria-controls="'.$kolom.'"', $html, "Tombol mata {$kolom} hilang di {$nama}.");
            }
        }

        // Kosong = kata sandi tidak diganti, jadi hanya form Tambah yang wajib diisi
        $this->assertSame(0, preg_match('/<input[^>]*name="password"[^>]*required/', $halaman['ubah']));

        // Pesan galat tetap terhubung ke kolomnya (WCAG 3.3.1)
        $html = (string) $this->actingAs($peneliti)
            ->from(route('pengguna.edit', $pengelola))
            ->followingRedirects()
            ->put(route('pengguna.update', $pengelola), ['name' => 'A', 'email' => $pengelola->email, 'role' => 'pengelola', 'password' => 'pendek', 'password_confirmation' => 'beda'])
            ->getContent();
        $this->assertStringContainsString('aria-describedby="password-error"', $html);
        $this->assertStringContainsString('id="password-error"', $html);
    }
}
