<?php

namespace Tests\Feature;

use App\Models\IndexSnapshot;
use App\Models\Institution;
use App\Models\ManualVerification;
use App\Models\Page;
use App\Models\Region;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Models\UniqueIssue;
use App\Models\User;
use App\Models\Website;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FailedWebsiteAndExportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Skenario 10 (Black-Box Feature Penuh):
     * Situs gagal_dimuat tetap tercatat, dikecualikan dari min-max/peringkat tanpa error,
     * dan ekspor PDF, XLSX, serta CSV berhasil mengembalikan HTTP 200 dengan isi berkas valid.
     */
    public function test_skenario_10_situs_gagal_dimuat_dikecualikan_dan_ekspor_pdf_xlsx_csv_valid(): void
    {
        [$peneliti, $pengelola, $portalUtama, $dinasAktif, $situsGagal] = $this->seedCompleteEvaluationDataset();

        // Buat snapshot melalui POST /snapshot
        $this->actingAs($peneliti)
            ->post(route('snapshot.store'), ['nama' => 'Snapshot Lengkap Skenario 10'])
            ->assertRedirect(route('snapshot.index'));

        $snapshot = IndexSnapshot::latest('id')->firstOrFail();

        // Situs gagal_dimuat tetap tercatat di DB, namun dikecualikan dari skor peringkat
        $this->assertDatabaseHas('websites', [
            'id' => $situsGagal->id,
            'status' => 'gagal_dimuat',
        ]);
        $this->assertDatabaseMissing('website_scores', [
            'snapshot_id' => $snapshot->id,
            'website_id' => $situsGagal->id,
        ]);

        // Halaman /laporan dapat diakses peneliti maupun pengelola
        $this->actingAs($pengelola)
            ->get(route('laporan.index', ['snapshot_id' => $snapshot->id]))
            ->assertOk()
            ->assertSee('Pusat Laporan')
            ->assertSee($portalUtama->url)
            ->assertSee($dinasAktif->url);

        // 1. Ekspor PDF -> HTTP 200, Content-Type application/pdf, magic header %PDF-
        $pdfResponse = $this->actingAs($pengelola)
            ->get(route('laporan.pdf', ['snapshot_id' => $snapshot->id]));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $pdfContent = $pdfResponse->getContent();
        $this->assertNotFalse($pdfContent);
        $this->assertStringStartsWith('%PDF-', $pdfContent);
        $this->assertGreaterThan(1000, strlen($pdfContent));

        // 2. Ekspor Excel (.xlsx) -> HTTP 200, MIME OpenXML Spreadsheet, arsip PKZIP valid
        $xlsxResponse = $this->actingAs($pengelola)
            ->get(route('laporan.xlsx', ['snapshot_id' => $snapshot->id]));

        $xlsxResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $xlsxResponse->headers->get('Content-Type')
        );
        $xlsxContent = $xlsxResponse->getContent();
        $this->assertNotFalse($xlsxContent);
        $this->assertStringStartsWith("PK\x03\x04", $xlsxContent);
        $this->assertStringContainsString('[Content_Types].xml', $xlsxContent);
        $this->assertStringContainsString('xl/workbook.xml', $xlsxContent);
        $this->assertStringContainsString('xl/worksheets/sheet4.xml', $xlsxContent);

        // 3. Ekspor Ringkasan CSV -> HTTP 200, mencantumkan situs aktif & situs gagal_dimuat
        $csvResponse = $this->actingAs($pengelola)
            ->get(route('laporan.csv', ['snapshot_id' => $snapshot->id]));

        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $csvText = (string) $csvResponse->getContent();
        $this->assertStringContainsString('https://penajamkab.go.id', $csvText);
        $this->assertStringContainsString('https://dishub.kukarkab.go.id', $csvText);
        $this->assertStringContainsString('gagal_dimuat', $csvText);
    }

    public function test_halaman_verifikasi_manual_sampling_deterministik_dan_statistik_ekspor_spss(): void
    {
        [$peneliti] = $this->seedCompleteEvaluationDataset();

        $this->actingAs($peneliti)
            ->post(route('snapshot.store'), ['nama' => 'Snapshot Statistik'])
            ->assertRedirect(route('snapshot.index'));

        // Bangkitkan sampel verifikasi ±10% dengan seed deterministik 20261215
        $this->actingAs($peneliti)
            ->post(route('verifikasi.generate'), ['seed' => 20261215])
            ->assertRedirect(route('verifikasi.index'));

        $firstRunIds = ManualVerification::orderBy('id')->pluck('unique_issue_id')->all();
        $this->assertNotEmpty($firstRunIds);

        // Bangkitkan ulang dengan seed yang sama -> sampel unique_issue_id identik 100%
        $this->actingAs($peneliti)
            ->post(route('verifikasi.generate'), ['seed' => 20261215])
            ->assertRedirect(route('verifikasi.index'));

        $secondRunIds = ManualVerification::orderBy('id')->pluck('unique_issue_id')->all();
        $this->assertSame($firstRunIds, $secondRunIds);

        // Tandai salah satu sampel sebagai benar_masalah + catatan
        $firstSample = ManualVerification::firstOrFail();
        $this->actingAs($peneliti)
            ->patch(route('verifikasi.update', $firstSample), [
                'hasil' => 'benar_masalah',
                'catatan' => 'Kontras teks terverifikasi 2.8:1 pada DevTools.',
            ])
            ->assertSessionHas('status');

        $this->assertSame('benar_masalah', $firstSample->fresh()->hasil);

        $this->actingAs($peneliti)
            ->get(route('verifikasi.index'))
            ->assertOk()
            ->assertSee('Ringkasan Ketepatan (Precision) per Alat')
            ->assertSee('Cakupan Kriteria WCAG 2.1 Level A + AA')
            ->assertSee('100,0%');

        // Halaman /statistik memuat Wilcoxon, Kendall W, Kruskal-Wallis, Spearman + peringatan sampel kecil, & Alfa Cronbach
        $this->actingAs($peneliti)
            ->get(route('statistik.index'))
            ->assertOk()
            ->assertSee('Uji Wilcoxon Bertanda')
            ->assertSee('Konkordansi Kendall W')
            ->assertSee('Uji Kruskal-Wallis H')
            ->assertSee('Korelasi Peringkat Spearman')
            ->assertSee('Peringatan ukuran sampel kecil')
            ->assertSee('Alfa Cronbach');

        // Ekspor Dataset Siap SPSS/JASP (Situs & Survei)
        $spssSitus = $this->actingAs($peneliti)->get(route('statistik.ekspor-spss', ['jenis' => 'situs']));
        $spssSitus->assertOk();
        $this->assertStringContainsString('skor_seluler_mean', (string) $spssSitus->getContent());

        $spssSurvei = $this->actingAs($peneliti)->get(route('statistik.ekspor-spss', ['jenis' => 'survei']));
        $spssSurvei->assertOk();
        $this->assertStringContainsString('sus1_searah', (string) $spssSurvei->getContent());
        $this->assertStringNotContainsString('email', (string) $spssSurvei->getContent());
    }

    /**
     * @return array{0: User, 1: User, 2: Website, 3: Website, 4: Website}
     */
    private function seedCompleteEvaluationDataset(): array
    {
        $peneliti = User::factory()->peneliti()->create();
        $pengelola = User::factory()->pengelola()->create();

        $ppu = Region::create(['kode' => 'PPU', 'nama' => 'Kabupaten Penajam Paser Utara']);
        $kukar = Region::create(['kode' => 'KUKAR', 'nama' => 'Kabupaten Kutai Kartanegara']);
        $bpn = Region::create(['kode' => 'BPN', 'nama' => 'Kota Balikpapan']);
        Region::create(['kode' => 'SMD', 'nama' => 'Kota Samarinda']);

        $instPemdaPpu = Institution::create(['region_id' => $ppu->id, 'nama' => 'Pemkab PPU', 'jenis' => 'pemda']);
        $instPemdaKukar = Institution::create(['region_id' => $kukar->id, 'nama' => 'Pemkab Kukar', 'jenis' => 'pemda']);
        $instPemdaBpn = Institution::create(['region_id' => $bpn->id, 'nama' => 'Pemkot Balikpapan', 'jenis' => 'pemda']);
        $instDinasPpu = Institution::create(['region_id' => $ppu->id, 'nama' => 'Disdukcapil PPU', 'jenis' => 'perangkat_daerah']);
        $instGagal = Institution::create(['region_id' => $kukar->id, 'nama' => 'Dishub Kukar', 'jenis' => 'perangkat_daerah']);

        $portalPpu = Website::create([
            'institution_id' => $instPemdaPpu->id,
            'url' => 'https://penajamkab.go.id',
            'jenis' => 'portal_utama',
            'disurvei' => true,
            'survey_token' => 'tokenppu000000000000000000000001',
            'status' => 'aktif',
        ]);
        $portalKukar = Website::create([
            'institution_id' => $instPemdaKukar->id,
            'url' => 'https://kukarkab.go.id',
            'jenis' => 'portal_utama',
            'disurvei' => true,
            'survey_token' => 'tokenkukar0000000000000000000002',
            'status' => 'aktif',
        ]);
        $portalBpn = Website::create([
            'institution_id' => $instPemdaBpn->id,
            'url' => 'https://web.balikpapan.go.id',
            'jenis' => 'portal_utama',
            'disurvei' => true,
            'survey_token' => 'tokenbpn000000000000000000000003',
            'status' => 'aktif',
        ]);
        $dinasAktif = Website::create([
            'institution_id' => $instDinasPpu->id,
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
            'tanggal_cek' => '2026-12-01',
        ]);

        foreach ([$portalPpu, $portalKukar, $portalBpn, $dinasAktif, $situsGagal] as $site) {
            Page::create([
                'website_id' => $site->id,
                'url' => $site->url,
                'url_norm' => $site->url,
                'tipe' => 'beranda',
                'urutan' => 1,
            ]);
        }

        // Impor fixture lighthouse_sample.csv untuk portalPpu & dinasAktif
        app(ImportService::class)->commitLighthouse(
            base_path('tests/fixtures/lighthouse_sample.csv'),
            'lighthouse_sample.csv'
        );

        // Tambahkan masalah unik lintas 3 alat
        $pages = Page::whereIn('website_id', [$portalPpu->id, $portalKukar->id, $portalBpn->id, $dinasAktif->id])->get();
        foreach ($pages as $idx => $pg) {
            for ($m = 1; $m <= ($idx + 2) * 3; $m++) {
                UniqueIssue::create([
                    'page_id' => $pg->id,
                    'kriteria_wcag' => $m % 2 === 0 ? '1.1.1' : '1.4.3',
                    'selector_norm' => "div.elemen-{$m}",
                    'terdeteksi_axe' => true,
                    'terdeteksi_wave' => $m % 2 === 0,
                    'terdeteksi_equal_access' => $m % 3 === 0,
                ]);
            }
        }

        // Tambahkan responden survei valid berjenjang (3 responden agar varians > 0 untuk Alfa Cronbach)
        $portalProfiles = [
            ['site' => $portalPpu, 'levels' => [3, 4, 5]],
            ['site' => $portalKukar, 'levels' => [2, 3, 4]],
            ['site' => $portalBpn, 'levels' => [3, 4, 5]],
        ];

        foreach ($portalProfiles as $profile) {
            foreach ($profile['levels'] as $lvl) {
                $resp = SurveyResponse::create([
                    'website_id' => $profile['site']->id,
                    'sumber' => 'form',
                    'perangkat' => 'seluler',
                    'tugas1' => true,
                    'tugas2' => true,
                    'tugas3' => true,
                    'is_valid' => true,
                ]);

                for ($n = 1; $n <= 18; $n++) {
                    SurveyAnswer::create([
                        'survey_response_id' => $resp->id,
                        'instrumen' => 'nielsen',
                        'nomor_butir' => $n,
                        'nilai' => $lvl,
                    ]);
                }

                for ($s = 1; $s <= 10; $s++) {
                    SurveyAnswer::create([
                        'survey_response_id' => $resp->id,
                        'instrumen' => 'sus',
                        'nomor_butir' => $s,
                        'nilai' => $s % 2 === 1 ? $lvl : (6 - $lvl),
                    ]);
                }
            }
        }

        return [$peneliti, $pengelola, $portalPpu, $dinasAktif, $situsGagal];
    }
}
