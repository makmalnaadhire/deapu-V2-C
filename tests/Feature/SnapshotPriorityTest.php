<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\LighthouseRun;
use App\Models\Page;
use App\Models\Region;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Models\UniqueIssue;
use App\Models\User;
use App\Models\Website;
use App\Services\PriorityService;
use App\Support\NumberFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SnapshotPriorityTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_snapshot_menyimpan_ipp_penuh_dan_ipp_teknis_serta_mengecualikan_situs_gagal_dimuat(): void
    {
        $peneliti = User::factory()->peneliti()->create();
        $region = Region::create(['kode' => 'PPU', 'nama' => 'Kabupaten Penajam Paser Utara']);
        $instPemda = Institution::create(['region_id' => $region->id, 'nama' => 'Pemkab PPU', 'jenis' => 'pemda']);
        $instDinas = Institution::create(['region_id' => $region->id, 'nama' => 'Disdukcapil PPU', 'jenis' => 'perangkat_daerah']);

        // 1 Portal Utama (disurvei = true): 1 halaman dengan 18 unique_issues -> IA = 66.6666667, IP = 70.0, IU = 63.75
        $portalUtama = Website::create([
            'institution_id' => $instPemda->id,
            'url' => 'https://penajamkab.go.id',
            'jenis' => 'portal_utama',
            'disurvei' => true,
            'status' => 'aktif',
        ]);

        // 2 Situs Perangkat Daerah aktif (disurvei = false):
        // - Situs A: 18 unique_issues -> IA = 66.6666667, IP = 70.0 -> IPP Teknis = 31,7 (Skenario 7)
        // - Situs B & C: 42 dan 6 unique_issues agar rentang min=6, max=42
        $dinasA = Website::create([
            'institution_id' => $instDinas->id,
            'url' => 'https://disdukcapil.penajamkab.go.id',
            'jenis' => 'perangkat_daerah',
            'disurvei' => false,
            'status' => 'aktif',
        ]);
        $dinasMax = Website::create([
            'institution_id' => $instDinas->id,
            'url' => 'https://dinkes.penajamkab.go.id',
            'jenis' => 'perangkat_daerah',
            'disurvei' => false,
            'status' => 'aktif',
        ]);
        $dinasMin = Website::create([
            'institution_id' => $instDinas->id,
            'url' => 'https://dpmptsp.penajamkab.go.id',
            'jenis' => 'perangkat_daerah',
            'disurvei' => false,
            'status' => 'aktif',
        ]);

        // 1 Situs gagal_dimuat (wajib dikecualikan)
        $dinasGagal = Website::create([
            'institution_id' => $instDinas->id,
            'url' => 'https://dishub.kukarkab.go.id',
            'jenis' => 'perangkat_daerah',
            'disurvei' => false,
            'status' => 'gagal_dimuat',
            'alasan_status' => 'HTTP 503',
        ]);

        $this->seedWebsiteMetrics($portalUtama, issueCount: 18, mobileMedian: 60.0, desktopMedian: 80.0);
        $this->seedWebsiteMetrics($dinasA, issueCount: 18, mobileMedian: 60.0, desktopMedian: 80.0);
        $this->seedWebsiteMetrics($dinasMax, issueCount: 42, mobileMedian: 50.0, desktopMedian: 60.0);
        $this->seedWebsiteMetrics($dinasMin, issueCount: 6, mobileMedian: 80.0, desktopMedian: 90.0);
        $this->seedWebsiteMetrics($dinasGagal, issueCount: 200, mobileMedian: 10.0, desktopMedian: 10.0);

        // Tambahkan survei valid pada portalUtama sehingga SUS_bar = 62.5 & N_bar = 3.6 -> IU = 63.75 (63,8)
        // SUS 62.5 => 2.5 * 25 => mis. 5 butir ganjil = 4 (kontribusi 15) + 5 butir genap = 3 (kontribusi 10) => 25 * 2.5 = 62.5
        // Nielsen 3.6 => total 18 butir = 64.8 -> gunakan 2 responden valid: responden 1 semua 4 (rata 4.0), responden 2: 9 butir=4 & 9 butir=2.4? Integer 1..5!
        // Dengan integer 1..5: 18 butir * 2 responden = 36 jawaban; 36 * 3.6 = 129.6 -> pakai 5 responden: 5 * 18 = 90 jawaban, 90 * 3.6 = 324 (54 jawaban bernilai 4 dan 36 jawaban bernilai 3: 54*4 + 36*3 = 216 + 108 = 324 -> 324 / 90 = 3.6 eksak!)
        $nielsenPool = array_merge(array_fill(0, 54, 4), array_fill(0, 36, 3));
        for ($r = 0; $r < 5; $r++) {
            $resp = SurveyResponse::create([
                'website_id' => $portalUtama->id,
                'sumber' => 'impor',
                'perangkat' => 'seluler',
                'tugas1' => true,
                'tugas2' => true,
                'tugas3' => true,
                'is_valid' => true,
            ]);

            for ($b = 1; $b <= 10; $b++) {
                SurveyAnswer::create([
                    'survey_response_id' => $resp->id,
                    'instrumen' => 'sus',
                    'nomor_butir' => $b,
                    'nilai' => $b % 2 === 1 ? 4 : 3,
                ]);
            }

            for ($n = 1; $n <= 18; $n++) {
                SurveyAnswer::create([
                    'survey_response_id' => $resp->id,
                    'instrumen' => 'nielsen',
                    'nomor_butir' => $n,
                    'nilai' => $nielsenPool[($r * 18) + ($n - 1)],
                ]);
            }
        }

        $snapshot = app(PriorityService::class)->createSnapshot('Snapshot Uji Fase 2', $peneliti->id);

        $this->assertNotEmpty($snapshot->catatan_peringatan); // Peringatan < 5 halaman tercatat
        $this->assertSame(4, $snapshot->websiteScores()->count()); // Situs gagal_dimuat dikecualikan

        $scorePortal = $snapshot->websiteScores()->where('website_id', $portalUtama->id)->firstOrFail();
        $this->assertSame('penuh', $scorePortal->jenis_ipp);
        $this->assertSame(1, $scorePortal->peringkat);
        $this->assertSame(1, $scorePortal->tingkatan);
        $this->assertSame('66,7', NumberFormatter::format($scorePortal->ia));
        $this->assertSame('70,0', NumberFormatter::format($scorePortal->ip));
        $this->assertSame('63,8', NumberFormatter::format($scorePortal->iu));
        $this->assertSame('33,2', NumberFormatter::format($scorePortal->ipp));

        $scoreDinasA = $snapshot->websiteScores()->where('website_id', $dinasA->id)->firstOrFail();
        $this->assertSame('teknis', $scoreDinasA->jenis_ipp);
        $this->assertNull($scoreDinasA->iu);
        $this->assertSame('31,7', NumberFormatter::format($scoreDinasA->ipp));
        $this->assertSame(2, $scoreDinasA->peringkat); // Di bawah dinasMax, di atas dinasMin
        $this->assertSame(2, $scoreDinasA->tingkatan); // n=3 -> peringkat 2 = Tingkatan 2 (Menengah)
    }

    private function seedWebsiteMetrics(Website $website, int $issueCount, float $mobileMedian, float $desktopMedian): void
    {
        $page = Page::create([
            'website_id' => $website->id,
            'url' => $website->url,
            'url_norm' => $website->url,
            'tipe' => 'beranda',
            'urutan' => 1,
        ]);

        for ($i = 1; $i <= $issueCount; $i++) {
            UniqueIssue::create([
                'page_id' => $page->id,
                'kriteria_wcag' => '1.1.1',
                'selector_norm' => "img.item-{$i}",
                'terdeteksi_axe' => true,
                'terdeteksi_wave' => false,
                'terdeteksi_equal_access' => false,
            ]);
        }

        for ($trial = 1; $trial <= 3; $trial++) {
            LighthouseRun::create([
                'page_id' => $page->id,
                'perangkat' => 'seluler',
                'percobaan' => $trial,
                'skor' => $mobileMedian,
                'fcp_s' => 2.0,
                'lcp_s' => 3.0,
                'tbt_ms' => 150.0,
                'cls' => 0.05,
                'versi' => '12.2.0',
                'tanggal_uji' => '2026-12-01',
            ]);
            LighthouseRun::create([
                'page_id' => $page->id,
                'perangkat' => 'komputer',
                'percobaan' => $trial,
                'skor' => $desktopMedian,
                'fcp_s' => 1.2,
                'lcp_s' => 2.0,
                'tbt_ms' => 80.0,
                'cls' => 0.01,
                'versi' => '12.2.0',
                'tanggal_uji' => '2026-12-01',
            ]);
        }
    }
}
