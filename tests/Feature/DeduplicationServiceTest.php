<?php

namespace Tests\Feature;

use App\Models\AuditImport;
use App\Models\Institution;
use App\Models\Page;
use App\Models\RawFinding;
use App\Models\Region;
use App\Models\UniqueIssue;
use App\Models\User;
use App\Models\Website;
use App\Services\DeduplicationService;
use App\Services\SelectorNormalizer;
use App\Services\UrlNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeduplicationServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verifikasi awal Skenario 1 menggunakan tests/fixtures/audit_dedup.csv:
     * 2 alat lapor pelanggaran A/AA identik pada halaman+elemen sama + 1 alat lapor pelanggaran lain,
     * ditambah baris perlu_tinjau & AAA -> tersimpan tepat 2 unique_issues.
     */
    public function test_deduplikasi_dari_fixture_csv_menyimpan_tepat_2_unique_issues(): void
    {
        $user = User::factory()->peneliti()->create();
        $region = Region::create(['kode' => 'PPU', 'nama' => 'Kabupaten Penajam Paser Utara']);
        $institution = Institution::create([
            'region_id' => $region->id,
            'nama' => 'Pemerintah Kabupaten PPU',
            'jenis' => 'pemda',
        ]);
        $website = Website::create([
            'institution_id' => $institution->id,
            'url' => 'https://penajamkab.go.id',
            'jenis' => 'portal_utama',
            'disurvei' => true,
            'status' => 'aktif',
        ]);

        $urlNormalizer = new UrlNormalizer();
        $selectorNormalizer = new SelectorNormalizer();
        $deduplicationService = new DeduplicationService($selectorNormalizer);

        $page = Page::create([
            'website_id' => $website->id,
            'url' => 'https://penajamkab.go.id',
            'url_norm' => $urlNormalizer->normalize('https://penajamkab.go.id'),
            'tipe' => 'beranda',
            'urutan' => 1,
        ]);

        $fixturePath = base_path('tests/fixtures/audit_dedup.csv');
        $handle = fopen($fixturePath, 'r');
        $this->assertNotFalse($handle);

        $headers = fgetcsv($handle);
        $this->assertNotFalse($headers);

        $import = AuditImport::create([
            'alat' => 'gabungan',
            'nama_berkas' => 'audit_dedup.csv',
            'jumlah_valid' => 0,
            'jumlah_ditolak' => 0,
            'user_id' => $user->id,
        ]);

        $validCount = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $record = array_combine($headers, $row);
            $matchedPage = Page::where('url_norm', $urlNormalizer->normalize($record['url_halaman']))->firstOrFail();
            $selectorNorm = $selectorNormalizer->normalize($record['selector_elemen']);
            $isCounted = DeduplicationService::shouldCount(
                $record['level'],
                $record['tipe'],
                $record['kriteria_wcag']
            );

            RawFinding::create([
                'audit_import_id' => $import->id,
                'page_id' => $matchedPage->id,
                'alat' => $record['alat'],
                'rule_id' => $record['rule_id'],
                'kriteria_wcag' => $record['kriteria_wcag'],
                'level' => $record['level'],
                'dampak' => $record['dampak'],
                'selector' => $record['selector_elemen'],
                'selector_norm' => $selectorNorm,
                'tipe' => $record['tipe'],
                'deskripsi' => $record['deskripsi'],
                'is_counted' => $isCounted,
            ]);
            $validCount++;
        }
        fclose($handle);

        $import->update(['jumlah_valid' => $validCount]);

        $uniqueCount = $deduplicationService->syncForImport($import);

        $this->assertSame(5, RawFinding::count());
        $this->assertSame(3, RawFinding::where('is_counted', true)->count());
        $this->assertSame(2, RawFinding::where('is_counted', false)->whereNull('unique_issue_id')->count());
        $this->assertSame(2, $uniqueCount);
        $this->assertSame(2, UniqueIssue::count());

        $mergedIssue = UniqueIssue::where('kriteria_wcag', '1.1.1')->firstOrFail();
        $this->assertSame('html > body > div.hero > img', $mergedIssue->selector_norm);
        $this->assertTrue($mergedIssue->terdeteksi_axe);
        $this->assertTrue($mergedIssue->terdeteksi_wave);
        $this->assertFalse($mergedIssue->terdeteksi_equal_access);

        $secondIssue = UniqueIssue::where('kriteria_wcag', '1.4.3')->firstOrFail();
        $this->assertFalse($secondIssue->terdeteksi_axe);
        $this->assertFalse($secondIssue->terdeteksi_wave);
        $this->assertTrue($secondIssue->terdeteksi_equal_access);
    }
}
