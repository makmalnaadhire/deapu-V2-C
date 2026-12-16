<?php

namespace Tests\Feature;

use App\Models\AuditImport;
use App\Models\Institution;
use App\Models\LighthouseRun;
use App\Models\Page;
use App\Models\RawFinding;
use App\Models\Region;
use App\Models\UniqueIssue;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AuditDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    private User $peneliti;

    private Page $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->peneliti = User::factory()->peneliti()->create();
        $region = Region::create(['kode' => 'PPU', 'nama' => 'Kabupaten Penajam Paser Utara']);
        $institution = Institution::create([
            'region_id' => $region->id,
            'nama' => 'Pemerintah Kabupaten Penajam Paser Utara',
            'jenis' => 'pemda',
        ]);
        $website = Website::create([
            'institution_id' => $institution->id,
            'url' => 'https://penajamkab.go.id',
            'jenis' => 'portal_utama',
            'disurvei' => true,
            'survey_token' => 'ppuportalutama2026deapusurvey001',
            'status' => 'aktif',
        ]);
        $this->page = Page::create([
            'website_id' => $website->id,
            'url' => 'https://penajamkab.go.id',
            'url_norm' => 'https://penajamkab.go.id',
            'tipe' => 'beranda',
            'urutan' => 1,
        ]);
    }

    /**
     * Skenario 1 (Black-Box Feature):
     * 2 alat lapor pelanggaran A/AA identik pada halaman+elemen sama + 1 alat lapor pelanggaran lain
     * -> melalui alur pratinjau dan simpan /impor/audit, tersimpan tepat 2 unique_issues.
     */
    public function test_skenario_1_impor_audit_pratinjau_simpan_dan_deduplikasi_otomatis_2_unique_issues(): void
    {
        $fixtureContent = (string) file_get_contents(base_path('tests/fixtures/audit_dedup.csv'));
        // Tambahkan 1 baris dengan URL tak dikenal untuk memastikan penolakan per baris tidak menggagalkan baris valid
        $csvWithInvalidRow = $fixtureContent."\nhttps://tidak-terdaftar.go.id,axe,image-alt,1.1.1,A,kritis,img,URL tidak terdaftar,pelanggaran\n";

        $upload = UploadedFile::fake()->createWithContent('audit_dedup.csv', $csvWithInvalidRow);

        $previewResponse = $this->actingAs($this->peneliti)
            ->post(route('impor.preview', ['jenis' => 'audit']), [
                'berkas_csv' => $upload,
            ]);

        $previewResponse->assertRedirect(route('impor.show', ['jenis' => 'audit']));
        $previewToken = session('import_preview.audit.token');
        $this->assertNotEmpty($previewToken);

        // Pastikan halaman pratinjau menampilkan jumlah valid (5), ditolak (1), dan alasan penolakan
        $this->actingAs($this->peneliti)
            ->get(route('impor.show', ['jenis' => 'audit']))
            ->assertOk()
            ->assertSee('Tahap 2: Pratinjau Sebelum Simpan')
            ->assertSee('tidak cocok dengan data pada tabel halaman');

        // Belum ada data masuk sebelum tombol Simpan Data Valid ditekan
        $this->assertSame(0, AuditImport::count());
        $this->assertSame(0, UniqueIssue::count());

        // Simpan data valid -> DeduplicationService berjalan otomatis
        $commitResponse = $this->actingAs($this->peneliti)
            ->post(route('impor.commit', ['jenis' => 'audit']), [
                'preview_token' => $previewToken,
            ]);

        $commitResponse->assertRedirect(route('impor.show', ['jenis' => 'audit']));
        $commitResponse->assertSessionHas('status');

        $import = AuditImport::firstOrFail();
        $this->assertSame('gabungan', $import->alat);
        $this->assertSame(5, $import->jumlah_valid);
        $this->assertSame(1, $import->jumlah_ditolak);

        $this->assertSame(5, RawFinding::count());
        $this->assertSame(3, RawFinding::where('is_counted', true)->count());
        $this->assertSame(2, RawFinding::where('is_counted', false)->whereNull('unique_issue_id')->count());
        $this->assertSame(2, UniqueIssue::count());

        $merged = UniqueIssue::where('page_id', $this->page->id)
            ->where('kriteria_wcag', '1.1.1')
            ->firstOrFail();
        $this->assertTrue($merged->terdeteksi_axe);
        $this->assertTrue($merged->terdeteksi_wave);
        $this->assertFalse($merged->terdeteksi_equal_access);

        $second = UniqueIssue::where('page_id', $this->page->id)
            ->where('kriteria_wcag', '1.4.3')
            ->firstOrFail();
        $this->assertTrue($second->terdeteksi_equal_access);
    }

    public function test_impor_lighthouse_kurang_dari_3_percobaan_menampilkan_peringatan_dan_menyimpan_valid(): void
    {
        $csv = implode("\n", [
            'url_halaman,perangkat,percobaan,skor_performa,fcp_s,lcp_s,tbt_ms,cls,versi_lighthouse,tanggal_uji',
            'https://penajamkab.go.id,seluler,1,58,2.6,3.9,290,0.06,12.2.0,2026-12-01',
            'https://penajamkab.go.id,seluler,2,62,2.4,3.6,250,0.05,12.2.0,2026-12-01',
            'https://penajamkab.go.id,komputer,1,80,1.2,2.0,90,0.01,12.2.0,2026-12-01',
        ]);

        $upload = UploadedFile::fake()->createWithContent('lh_partial.csv', $csv);

        $this->actingAs($this->peneliti)
            ->post(route('impor.preview', ['jenis' => 'lighthouse']), [
                'berkas_csv' => $upload,
            ])
            ->assertRedirect(route('impor.show', ['jenis' => 'lighthouse']));

        $previewToken = session('import_preview.lighthouse.token');

        $this->actingAs($this->peneliti)
            ->get(route('impor.show', ['jenis' => 'lighthouse']))
            ->assertOk()
            ->assertSee('baru memiliki 2 dari 3 percobaan Lighthouse')
            ->assertSee('baru memiliki 1 dari 3 percobaan Lighthouse');

        $this->actingAs($this->peneliti)
            ->post(route('impor.commit', ['jenis' => 'lighthouse']), [
                'preview_token' => $previewToken,
            ])
            ->assertRedirect(route('impor.show', ['jenis' => 'lighthouse']))
            ->assertSessionHas('import_warnings');

        $this->assertSame(3, LighthouseRun::count());
    }

    public function test_unduh_templat_csv_baku_berhasil_untuk_ketiga_jenis(): void
    {
        foreach (['audit', 'lighthouse', 'survei'] as $jenis) {
            $response = $this->actingAs($this->peneliti)
                ->get(route('impor.template', ['jenis' => $jenis]));

            $response->assertOk();
            $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        }
    }
}
