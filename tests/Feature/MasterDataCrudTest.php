<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Page;
use App\Models\Region;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_peneliti_dapat_mengelola_wilayah_instansi_situs_status_token_dan_batas_5_halaman(): void
    {
        $peneliti = User::factory()->peneliti()->create();

        // 1. Wilayah
        $this->actingAs($peneliti)
            ->post(route('kelola.wilayah.store'), [
                'kode' => 'ppu',
                'nama' => 'Kabupaten Penajam Paser Utara',
            ])
            ->assertRedirect(route('kelola.wilayah.index'));

        $region = Region::where('kode', 'PPU')->firstOrFail();

        // 2. Instansi
        $this->actingAs($peneliti)
            ->post(route('kelola.instansi.store'), [
                'region_id' => $region->id,
                'nama' => 'Pemerintah Kabupaten PPU',
                'jenis' => 'pemda',
            ])
            ->assertRedirect(route('kelola.instansi.index'));

        $institution = Institution::firstOrFail();

        // 3. Situs (disurvei = true -> otomatis punya survey_token 32 karakter)
        $this->actingAs($peneliti)
            ->post(route('kelola.situs.store'), [
                'institution_id' => $institution->id,
                'url' => 'https://penajamkab.go.id/',
                'jenis' => 'portal_utama',
                'disurvei' => '1',
                'status' => 'aktif',
                'tanggal_cek' => '2026-12-15',
            ])
            ->assertRedirect(route('kelola.situs.index'));

        $website = Website::firstOrFail();
        $this->assertTrue($website->disurvei);
        $this->assertNotNull($website->survey_token);
        $this->assertSame(32, strlen($website->survey_token));

        $oldToken = $website->survey_token;
        $this->actingAs($peneliti)
            ->post(route('kelola.situs.generate-token', $website))
            ->assertRedirect(route('kelola.situs.index'));
        $this->assertNotSame($oldToken, $website->fresh()->survey_token);

        // Toggle status ke gagal_dimuat tanpa alasan harus ditolak
        $this->actingAs($peneliti)
            ->patch(route('kelola.situs.toggle-status', $website), [
                'status' => 'gagal_dimuat',
                'alasan_status' => '',
            ])
            ->assertSessionHasErrors('alasan_status');

        // Toggle status dengan alasan berhasil
        $this->actingAs($peneliti)
            ->patch(route('kelola.situs.toggle-status', $website), [
                'status' => 'gagal_dimuat',
                'alasan_status' => 'Server HTTP 503',
            ])
            ->assertRedirect(route('kelola.situs.index'));

        $this->assertSame('gagal_dimuat', $website->fresh()->status);
        $this->assertSame('Server HTTP 503', $website->fresh()->alasan_status);

        // 4. Halaman: penambahan bertahap 1 beranda + 4 layanan dengan normalisasi url_norm
        $this->actingAs($peneliti)
            ->post(route('kelola.halaman.store'), [
                'website_id' => $website->id,
                'url' => 'HTTPS://PENAJAMKAB.GO.ID/',
                'tipe' => 'beranda',
                'urutan' => 1,
            ])
            ->assertRedirect(route('kelola.halaman.index', ['website_id' => $website->id]));

        $this->assertSame('https://penajamkab.go.id', Page::firstOrFail()->url_norm);

        // Indikator kelengkapan pada halaman daftar situs tampil (1/5 Halaman)
        $this->actingAs($peneliti)
            ->get(route('kelola.situs.index'))
            ->assertOk()
            ->assertSee('1/5 Halaman (Belum Lengkap)');

        // Tidak boleh menambah beranda kedua
        $this->actingAs($peneliti)
            ->post(route('kelola.halaman.store'), [
                'website_id' => $website->id,
                'url' => 'https://penajamkab.go.id/home2',
                'tipe' => 'beranda',
                'urutan' => 2,
            ])
            ->assertSessionHasErrors('tipe');

        // Tambah 4 halaman layanan -> lengkap 5/5
        for ($i = 2; $i <= 5; $i++) {
            $this->actingAs($peneliti)
                ->post(route('kelola.halaman.store'), [
                    'website_id' => $website->id,
                    'url' => "https://penajamkab.go.id/layanan-{$i}",
                    'tipe' => 'layanan',
                    'urutan' => $i,
                ])
                ->assertRedirect(route('kelola.halaman.index', ['website_id' => $website->id]));
        }

        $this->assertSame(5, $website->pages()->count());
        $this->actingAs($peneliti)
            ->get(route('kelola.situs.index'))
            ->assertOk()
            ->assertSee('5/5 Halaman (Lengkap)');
    }
}
