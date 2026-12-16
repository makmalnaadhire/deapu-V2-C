<?php

namespace Tests\Feature;

use App\Models\IndexSnapshot;
use App\Models\Institution;
use App\Models\LighthouseRun;
use App\Models\ManualVerification;
use App\Models\Page;
use App\Models\Region;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Models\UniqueIssue;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourPagesAndSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_snapshot_peneliti_mengecualikan_situs_gagal_dimuat_dan_memisahkan_peringkat_dua_kelompok(): void
    {
        [$peneliti, $pengelola, $portalUtama, $dinasAktif, $situsGagal] = $this->seedScenarioTenData();

        // Hitung Ulang & Simpan Snapshot melalui POST /snapshot
        $response = $this->actingAs($peneliti)
            ->post(route('snapshot.store'), [
                'nama' => 'Snapshot Skenario 10',
            ]);

        $response->assertRedirect(route('snapshot.index'));
        $response->assertSessionHas('status');

        $snapshot = IndexSnapshot::where('nama', 'Snapshot Skenario 10')->firstOrFail();

        // Bobot disimpan sebagai pecahan eksak 1/3 presisi penuh
        $this->assertEqualsWithDelta(1.0 / 3.0, $snapshot->w_a, 1e-12);
        $this->assertEqualsWithDelta(1.0 / 3.0, $snapshot->w_p, 1e-12);
        $this->assertEqualsWithDelta(1.0 / 3.0, $snapshot->w_u, 1e-12);

        // Situs gagal_dimuat tetap tercatat di tabel websites tetapi DIKECUALIKAN dari website_scores
        $this->assertDatabaseHas('websites', [
            'id' => $situsGagal->id,
            'status' => 'gagal_dimuat',
        ]);
        $this->assertDatabaseMissing('website_scores', [
            'snapshot_id' => $snapshot->id,
            'website_id' => $situsGagal->id,
        ]);

        // Total situs dinilai hanya 2 situs aktif, terpisah menjadi 1 penuh (rank 1) & 1 teknis (rank 1)
        $this->assertSame(2, $snapshot->websiteScores()->count());

        $scorePortal = $snapshot->websiteScores()->where('website_id', $portalUtama->id)->firstOrFail();
        $this->assertSame('penuh', $scorePortal->jenis_ipp);
        $this->assertSame(1, $scorePortal->peringkat);
        $this->assertSame(1, $scorePortal->tingkatan);
        $this->assertNotNull($scorePortal->iu);

        $scoreDinas = $snapshot->websiteScores()->where('website_id', $dinasAktif->id)->firstOrFail();
        $this->assertSame('teknis', $scoreDinas->jenis_ipp);
        $this->assertSame(1, $scoreDinas->peringkat);
        $this->assertSame(1, $scoreDinas->tingkatan);
        $this->assertNull($scoreDinas->iu);

        // 1. Dasbor Komparatif dapat diakses peneliti & pengelola, memuat 3 canvas + tabel alternatif WCAG
        foreach ([$peneliti, $pengelola] as $actor) {
            $this->actingAs($actor)
                ->get(route('dashboard', ['snapshot_id' => $snapshot->id]))
                ->assertOk()
                ->assertSee('Dasbor Komparatif Evaluasi DEAPU')
                ->assertSee('chart-ipp-ranking')
                ->assertSee('chart-wilayah')
                ->assertSee('chart-lighthouse-device')
                ->assertSee('Tabel data alternatif Grafik Peringkat IPP')
                ->assertSee('Tabel data alternatif Perbandingan Indeks per 4 Wilayah')
                ->assertSee('Tabel data alternatif Perbandingan Performa Seluler vs Komputer')
                ->assertSee($situsGagal->url);
        }

        // 2. Halaman Peringkat & Tingkatan memuat 2 tab terpisah & daftar situs gagal dimuat
        $this->actingAs($pengelola)
            ->get(route('prioritas.index', ['snapshot_id' => $snapshot->id]))
            ->assertOk()
            ->assertSee('Kelompok A: Portal Utama — IPP Penuh')
            ->assertSee('Kelompok B: Perangkat Daerah — IPP Teknis')
            ->assertSee('Situs Gagal Dimuat');

        // 3. Halaman Rincian Situs menampilkan skor, badge alat, status verifikasi, dan indikator LCP <= 2,5 dtk
        $this->actingAs($pengelola)
            ->get(route('situs.show', ['website' => $portalUtama->id, 'snapshot_id' => $snapshot->id]))
            ->assertOk()
            ->assertSee('1.1.1')
            ->assertSee('axe')
            ->assertSee('WAVE')
            ->assertSee('Benar Masalah')
            ->assertSee('Baik (≤ 2,5 dtk)')
            ->assertSee('Lambat (> 2,5 dtk)');

        // Rincian situs gagal_dimuat tetap dapat dibuka tanpa error
        $this->actingAs($pengelola)
            ->get(route('situs.show', $situsGagal))
            ->assertOk()
            ->assertSee('Situs Berstatus Gagal Dimuat');

        // 4. Halaman Simulasi Bobot memuat 4 preset, 3 slider, dan tidak mengubah DB
        $snapshotCountBefore = IndexSnapshot::count();
        $this->actingAs($pengelola)
            ->get(route('simulasi.index', ['snapshot_id' => $snapshot->id]))
            ->assertOk()
            ->assertSee('Simulasi Sensitivitas Bobot IPP')
            ->assertSee('Dominan Aksesibilitas')
            ->assertSee('Dominan Performa')
            ->assertSee('Dominan Usability')
            ->assertSee('slider-wa')
            ->assertSee('slider-wp')
            ->assertSee('slider-wu');
        $this->assertSame($snapshotCountBefore, IndexSnapshot::count());

        // 5. Halaman Metodologi memuat Rumus 2.1 - 2.4, Normalisasi Selector, dan Tertil
        $this->actingAs($pengelola)
            ->get(route('metodologi.index'))
            ->assertOk()
            ->assertSee('Rumus 2.1')
            ->assertSee('Rumus 2.2')
            ->assertSee('Rumus 2.3')
            ->assertSee('Rumus 2.4')
            ->assertSee('Aturan Normalisasi CSS Selector')
            ->assertSee('Metode Tertil');
    }

    /**
     * @return array{0: User, 1: User, 2: Website, 3: Website, 4: Website}
     */
    private function seedScenarioTenData(): array
    {
        $peneliti = User::factory()->peneliti()->create();
        $pengelola = User::factory()->pengelola()->create();

        $ppu = Region::create(['kode' => 'PPU', 'nama' => 'Kabupaten Penajam Paser Utara']);
        $kukar = Region::create(['kode' => 'KUKAR', 'nama' => 'Kabupaten Kutai Kartanegara']);
        Region::create(['kode' => 'BPN', 'nama' => 'Kota Balikpapan']);
        Region::create(['kode' => 'SMD', 'nama' => 'Kota Samarinda']);

        $instPemda = Institution::create(['region_id' => $ppu->id, 'nama' => 'Pemkab PPU', 'jenis' => 'pemda']);
        $instDinas = Institution::create(['region_id' => $ppu->id, 'nama' => 'Disdukcapil PPU', 'jenis' => 'perangkat_daerah']);
        $instGagal = Institution::create(['region_id' => $kukar->id, 'nama' => 'Dishub Kukar', 'jenis' => 'perangkat_daerah']);

        $portalUtama = Website::create([
            'institution_id' => $instPemda->id,
            'url' => 'https://penajamkab.go.id',
            'jenis' => 'portal_utama',
            'disurvei' => true,
            'survey_token' => 'tokenppuportalutama2026deapu0001',
            'status' => 'aktif',
        ]);

        $dinasAktif = Website::create([
            'institution_id' => $instDinas->id,
            'url' => 'https://disdukcapil.penajamkab.go.id',
            'jenis' => 'perangkat_daerah',
            'disurvei' => false,
            'status' => 'aktif',
        ]);

        $situsGagal = Website::create([
            'institution_id' => $instGagal->id,
            'url' => 'https://dishub.kukarkab.go.id',
            'jenis' => 'perangkat_daerah',
            'disurvei' => false,
            'status' => 'gagal_dimuat',
            'alasan_status' => 'HTTP 503 Service Unavailable',
            'tanggal_cek' => '2026-12-15',
        ]);

        // Halaman, UniqueIssue + Verifikasi Manual, dan Lighthouse pada Portal Utama
        $pagePortal = Page::create([
            'website_id' => $portalUtama->id,
            'url' => 'https://penajamkab.go.id',
            'url_norm' => 'https://penajamkab.go.id',
            'tipe' => 'beranda',
            'urutan' => 1,
        ]);

        $issue = UniqueIssue::create([
            'page_id' => $pagePortal->id,
            'kriteria_wcag' => '1.1.1',
            'selector_norm' => 'main > img.banner',
            'terdeteksi_axe' => true,
            'terdeteksi_wave' => true,
            'terdeteksi_equal_access' => false,
        ]);

        ManualVerification::create([
            'unique_issue_id' => $issue->id,
            'alat_sampel' => 'axe',
            'hasil' => 'benar_masalah',
            'catatan' => 'Atribut alt benar-benar kosong',
            'user_id' => $peneliti->id,
            'seed' => 12345,
        ]);

        // Seluler: LCP 3.5 dtk (> 2.5 -> Lambat), Komputer: LCP 2.0 dtk (<= 2.5 -> Baik)
        for ($t = 1; $t <= 3; $t++) {
            LighthouseRun::create([
                'page_id' => $pagePortal->id,
                'perangkat' => 'seluler',
                'percobaan' => $t,
                'skor' => 60.0,
                'fcp_s' => 2.4,
                'lcp_s' => 3.5,
                'tbt_ms' => 240.0,
                'cls' => 0.05,
                'versi' => '12.2.0',
                'tanggal_uji' => '2026-12-15',
            ]);
            LighthouseRun::create([
                'page_id' => $pagePortal->id,
                'perangkat' => 'komputer',
                'percobaan' => $t,
                'skor' => 80.0,
                'fcp_s' => 1.2,
                'lcp_s' => 2.0,
                'tbt_ms' => 80.0,
                'cls' => 0.01,
                'versi' => '12.2.0',
                'tanggal_uji' => '2026-12-15',
            ]);
        }

        // 1 Responden survei valid pada Portal Utama
        $resp = SurveyResponse::create([
            'website_id' => $portalUtama->id,
            'sumber' => 'form',
            'perangkat' => 'seluler',
            'tugas1' => true,
            'tugas2' => true,
            'tugas3' => true,
            'is_valid' => true,
        ]);
        for ($i = 1; $i <= 18; $i++) {
            SurveyAnswer::create([
                'survey_response_id' => $resp->id,
                'instrumen' => 'nielsen',
                'nomor_butir' => $i,
                'nilai' => 4,
            ]);
        }
        for ($i = 1; $i <= 10; $i++) {
            SurveyAnswer::create([
                'survey_response_id' => $resp->id,
                'instrumen' => 'sus',
                'nomor_butir' => $i,
                'nilai' => $i % 2 === 1 ? 4 : 2,
            ]);
        }

        // Halaman & metrik pada Dinas Aktif
        $pageDinas = Page::create([
            'website_id' => $dinasAktif->id,
            'url' => 'https://disdukcapil.penajamkab.go.id',
            'url_norm' => 'https://disdukcapil.penajamkab.go.id',
            'tipe' => 'beranda',
            'urutan' => 1,
        ]);
        for ($k = 1; $k <= 5; $k++) {
            UniqueIssue::create([
                'page_id' => $pageDinas->id,
                'kriteria_wcag' => '1.4.3',
                'selector_norm' => "p.teks-{$k}",
                'terdeteksi_axe' => true,
                'terdeteksi_wave' => false,
                'terdeteksi_equal_access' => false,
            ]);
        }
        for ($t = 1; $t <= 3; $t++) {
            LighthouseRun::create([
                'page_id' => $pageDinas->id,
                'perangkat' => 'seluler',
                'percobaan' => $t,
                'skor' => 70.0,
                'fcp_s' => 2.1,
                'lcp_s' => 2.4,
                'tbt_ms' => 150.0,
                'cls' => 0.03,
                'versi' => '12.2.0',
                'tanggal_uji' => '2026-12-15',
            ]);
            LighthouseRun::create([
                'page_id' => $pageDinas->id,
                'perangkat' => 'komputer',
                'percobaan' => $t,
                'skor' => 88.0,
                'fcp_s' => 1.0,
                'lcp_s' => 1.6,
                'tbt_ms' => 50.0,
                'cls' => 0.01,
                'versi' => '12.2.0',
                'tanggal_uji' => '2026-12-15',
            ]);
        }

        return [$peneliti, $pengelola, $portalUtama, $dinasAktif, $situsGagal];
    }
}
