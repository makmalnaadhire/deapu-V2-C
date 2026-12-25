<?php

namespace Tests\Feature;

use App\Models\IndexSnapshot;
use App\Models\Institution;
use App\Models\Page;
use App\Models\Region;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteScore;
use App\Services\PriorityService;
use App\Services\ReportService;
use App\Support\SnapshotWarningFormatter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\MengisiMetrikSintetis;
use Tests\TestCase;

class SitusTidakLengkapTest extends TestCase
{
    use MengisiMetrikSintetis;
    use RefreshDatabase;

    private User $peneliti;

    protected function setUp(): void
    {
        parent::setUp();
        $this->peneliti = User::factory()->peneliti()->create();
        foreach (['PPU', 'KUKAR', 'BPN', 'SMD'] as $kode) {
            Region::create(['kode' => $kode, 'nama' => "Wilayah {$kode}"]);
        }
    }

    public function test_situs_tanpa_lighthouse_tidak_diperingkat_dan_tidak_dianggap_skor_nol(): void
    {
        $lengkapA = $this->buatSitus('PPU', 'lengkap-a', temuan: 6, seluler: 60, komputer: 80);
        $lengkapB = $this->buatSitus('BPN', 'lengkap-b', temuan: 2, seluler: 80, komputer: 90);
        $tanpaData = $this->buatSitus('SMD', 'tanpa-data', temuan: 4);
        $hanyaSeluler = $this->buatSitus('KUKAR', 'hanya-seluler', temuan: 4, seluler: 70);

        $snapshot = $this->buatSnapshot();

        $this->assertSame(
            [$lengkapA->id, $lengkapB->id],
            $snapshot->websiteScores()->orderBy('peringkat')->pluck('website_id')->all()
        );
        foreach ([$tanpaData, $hanyaSeluler] as $situs) {
            $this->assertDatabaseMissing('website_scores', ['website_id' => $situs->id]);
            $this->assertContains(
                "{$situs->institution->nama} ({$situs->url}): Data belum lengkap (IP); situs tidak diperingkat.",
                $snapshot->catatan_peringatan
            );
        }
        $this->assertCount(2, SnapshotWarningFormatter::pesanTidakDiperingkat($snapshot->catatan_peringatan));
    }

    public function test_situs_tidak_lengkap_tetap_ikut_min_max_ia_sesuai_prd(): void
    {
        $lengkap = $this->buatSitus('PPU', 'lengkap', temuan: 5, seluler: 60, komputer: 80);
        $this->buatSitus('BPN', 'terbaik', temuan: 1, seluler: 60, komputer: 80);
        $this->buatSitus('SMD', 'terburuk-tanpa-lighthouse', temuan: 9);

        $snapshot = $this->buatSnapshot();

        // min = 1, max = 9 (dari situs aktif yang tidak diperingkat) -> IA = (9 - 5) / 8 * 100 = 50
        $this->assertEqualsWithDelta(50.0, $snapshot->websiteScores()->where('website_id', $lengkap->id)->value('ia'), 1e-9);
    }

    public function test_portal_disurvei_tanpa_responden_valid_tidak_diperingkat(): void
    {
        $adaSurvei = $this->buatSitus('PPU', 'ada-survei', temuan: 6, seluler: 60, komputer: 80, disurvei: true);
        $this->isiSurvei($adaSurvei, 4);
        $tanpaSurvei = $this->buatSitus('BPN', 'tanpa-survei', temuan: 2, seluler: 60, komputer: 80, disurvei: true);
        $kosong = $this->buatSitus('SMD', 'kosong', temuan: 3, disurvei: true);

        $snapshot = $this->buatSnapshot();

        $this->assertSame([$adaSurvei->id], $snapshot->websiteScores()->pluck('website_id')->all());
        $pesan = implode("\n", $snapshot->catatan_peringatan);
        $this->assertStringContainsString("({$tanpaSurvei->url}): Data belum lengkap (IU); situs tidak diperingkat.", $pesan);
        $this->assertStringContainsString("({$kosong->url}): Data belum lengkap (IP, IU); situs tidak diperingkat.", $pesan);
        $this->assertStringNotContainsString('IU ditetapkan 0,0', $pesan);
    }

    public function test_skor_lighthouse_nol_yang_asli_tetap_diperingkat(): void
    {
        $nol = $this->buatSitus('PPU', 'skor-nol', temuan: 6, seluler: 0, komputer: 0);
        $this->buatSitus('BPN', 'biasa', temuan: 2, seluler: 80, komputer: 90);

        $skor = $this->buatSnapshot()->websiteScores()->where('website_id', $nol->id)->firstOrFail();

        $this->assertSame(0.0, $skor->ip);
        $this->assertSame(1, $skor->peringkat);
    }

    public function test_situs_tanpa_temuan_audit_diberi_peringatan_tetapi_tetap_diperingkat(): void
    {
        $tanpaAudit = $this->buatSitus('PPU', 'tanpa-audit', temuan: 0, seluler: 60, komputer: 80);
        $diaudit = $this->buatSitus('BPN', 'diaudit', temuan: 2, seluler: 80, komputer: 90);

        $snapshot = $this->buatSnapshot();
        $pesan = implode("\n", $snapshot->catatan_peringatan);

        $this->assertSame(2, $snapshot->websiteScores()->count());
        $this->assertStringContainsString("({$tanpaAudit->url}): Data belum lengkap; tidak ada temuan audit", $pesan);
        $this->assertStringNotContainsString("({$diaudit->url}): Data belum lengkap", $pesan);
    }

    public function test_baris_lama_berperingkat_null_tidak_dihitung_di_statistik_dasbor_dan_laporan(): void
    {
        $snapshot = $this->buatSnapshotDenganBarisLama();
        $this->actingAs($this->peneliti);

        $statistik = $this->get('/statistik')->assertOk();
        foreach (['ia', 'ip', 'ipp'] as $indeks) {
            $this->assertSame(8, $statistik->viewData('kruskalWallis')[$indeks]['n']);
        }

        $rerataIp = (float) WebsiteScore::whereNotNull('peringkat')->avg('ip');
        $dasbor = $this->get('/dashboard')->assertOk()->assertDontSee('Tingkatan 0')->assertDontSee('Tidak Diketahui');
        $this->assertEqualsWithDelta($rerataIp, $dasbor->viewData('avgIP'), 1e-9);
        $this->assertCount(8, $dasbor->viewData('ippTeknisChartRows'));

        $this->get('/prioritas')->assertOk()
            ->assertSee('Perangkat Daerah, IPP Teknis (8)')
            ->assertSee('Situs Tidak Diperingkat (1)')
            ->assertDontSee('Tingkatan 0');

        $laporan = $this->get('/laporan')->assertOk()
            ->assertSee('Situs Aktif: 9')
            ->assertSee('Situs Diperingkat: 8')
            ->assertSee('Situs Tidak Diperingkat (1)')
            ->assertDontSee('Tingkatan 0')
            ->assertDontSee('#0');
        $this->assertCount(8, $laporan->viewData('payload')['site_details']);
        $this->assertEqualsWithDelta($rerataIp, $laporan->viewData('payload')['avg_ip'], 1e-9);

        $this->get('/snapshot')->assertOk();
        $this->get('/simulasi')->assertOk();
        $this->assertSame($snapshot->id, IndexSnapshot::latest('id')->value('id'));
    }

    public function test_rincian_situs_lama_menampilkan_tidak_diperingkat(): void
    {
        $this->buatSnapshotDenganBarisLama();
        $situs = Website::where('url', 'https://lama-tanpa-ip.example')->firstOrFail();

        $this->actingAs($this->peneliti)->get("/situs/{$situs->id}")
            ->assertOk()
            ->assertSee('Tidak diperingkat')
            ->assertDontSee('Tingkatan 0');
    }

    public function test_isi_ekspor_csv_excel_dan_spss_memisahkan_situs_yang_tidak_diperingkat(): void
    {
        $snapshot = $this->buatSnapshotDenganBarisLama();
        $layanan = app(ReportService::class);

        $baris = array_map(
            fn (string $line): array => str_getcsv($line, ',', '"', ''),
            array_filter(explode("\n", trim(str_replace("\xEF\xBB\xBF", '', $layanan->generateSummaryCsv($snapshot)))))
        );
        $kolom = array_flip(array_shift($baris));
        $perUrl = [];
        foreach ($baris as $b) {
            $this->assertArrayNotHasKey($b[$kolom['url_situs']], $perUrl, 'Situs tidak boleh muncul dua kali di CSV.');
            $perUrl[$b[$kolom['url_situs']]] = $b;
        }
        $this->assertCount(10, $perUrl);

        $tanpaIp = $perUrl['https://lama-tanpa-ip.example'];
        $this->assertSame('Dikecualikan', $tanpaIp[$kolom['kelompok_ipp']]);
        $this->assertSame('Tidak Diperingkat', $tanpaIp[$kolom['label_tingkatan']]);
        $this->assertSame('', $tanpaIp[$kolom['ip']]);
        $this->assertSame('', $tanpaIp[$kolom['peringkat']]);
        $this->assertSame('gagal_dimuat', $perUrl['https://lama-gagal.example'][$kolom['status_situs']]);

        $peringkat = array_values(array_filter(array_column($baris, $kolom['peringkat'])));
        $this->assertSame(['1', '2', '3', '4', '5', '6', '7', '8'], $peringkat);

        $xlsx = $layanan->generateXlsxBytes($snapshot);
        $this->assertSame(8, substr_count($this->bacaLembar($xlsx, 2), 'Dinas s-'));
        $this->assertStringNotContainsString('lama-tanpa-ip', $this->bacaLembar($xlsx, 2));
        $this->assertStringNotContainsString('Tidak Diketahui', $this->bacaLembar($xlsx, 3));
        $this->assertStringContainsString('lama-gagal', $this->bacaLembar($xlsx, 4));
        $this->assertStringContainsString('lama-tanpa-ip', $this->bacaLembar($xlsx, 5));
        $this->assertStringNotContainsString('lama-gagal', $this->bacaLembar($xlsx, 5));

        $this->assertStringStartsWith('%PDF-', $layanan->generatePdfBytes($snapshot));
        $pdf = view('pdf.laporan', $layanan->buildReportPayload($snapshot))->render();
        $this->assertStringContainsString('Daftar Situs Tidak Diperingkat', $pdf);
        $this->assertStringNotContainsString('Tidak Diketahui', $pdf);

        $spss = explode("\n", trim($layanan->generateSpssCsv($snapshot)));
        $kolomSpss = array_flip(str_getcsv($spss[0], ',', '"', ''));
        foreach ($spss as $line) {
            if (str_contains($line, 'lama-tanpa-ip')) {
                $sel = str_getcsv($line, ',', '"', '');
                foreach (['ip', 'ipp', 'peringkat', 'tingkatan'] as $nama) {
                    $this->assertSame('', $sel[$kolomSpss[$nama]], "Kolom {$nama} harus kosong, bukan 0.");
                }
            }
        }
        $this->assertCount(11, $spss);
    }

    public function test_laporan_mengurutkan_portal_utama_lebih_dulu_lalu_peringkat(): void
    {
        foreach (['PPU', 'BPN'] as $i => $kode) {
            $portal = $this->buatSitus($kode, "portal-{$i}", temuan: 3 + $i, seluler: 60, komputer: 80, disurvei: true);
            $this->isiSurvei($portal, 4);
            $this->buatSitus($kode, "dinas-{$i}", temuan: 5 + $i, seluler: 50, komputer: 70);
        }

        $rincian = app(ReportService::class)->buildReportPayload($this->buatSnapshot())['site_details'];

        $this->assertSame(
            [['Portal Utama (IPP Penuh)', 1], ['Portal Utama (IPP Penuh)', 2], ['Perangkat Daerah (IPP Teknis)', 1], ['Perangkat Daerah (IPP Teknis)', 2]],
            array_map(fn (array $d): array => [$d['kelompok'], $d['peringkat']], $rincian)
        );
    }

    /**
     * Snapshot dari versi lama aplikasi: 8 situs diperingkat, 1 situs aktif tanpa IP, dan 1 situs gagal
     * dimuat, dua yang terakhir berperingkat null. Migrasi repo belum mengizinkan null, jadi kolomnya
     * dilonggarkan di tes ini saja.
     */
    private function buatSnapshotDenganBarisLama(): IndexSnapshot
    {
        Schema::table('website_scores', function (Blueprint $table): void {
            foreach (['nilai_akses_mentah', 'ia', 'ip', 'ipp'] as $kolom) {
                $table->double($kolom)->nullable()->change();
            }
            $table->unsignedInteger('peringkat')->nullable()->change();
            $table->unsignedTinyInteger('tingkatan')->nullable()->change();
        });

        foreach (['PPU', 'KUKAR', 'BPN', 'SMD'] as $i => $kode) {
            $this->buatSitus($kode, "s-{$i}a", temuan: 2 + $i, seluler: 40 + $i, komputer: 60 + $i);
            $this->buatSitus($kode, "s-{$i}b", temuan: 6 + $i, seluler: 70 + $i, komputer: 80 + $i);
        }
        $snapshot = $this->buatSnapshot();

        $tanpaIp = $this->buatSitus('PPU', 'lama-tanpa-ip', temuan: 4);
        $gagal = $this->buatSitus('SMD', 'lama-gagal', temuan: 0, status: 'gagal_dimuat');
        foreach ([[$tanpaIp, 42.9], [$gagal, null]] as [$situs, $ia]) {
            WebsiteScore::create(['snapshot_id' => $snapshot->id, 'website_id' => $situs->id, 'jenis_ipp' => 'teknis', 'ia' => $ia]);
        }
        $snapshot->update(['catatan_peringatan' => [
            ['jenis' => 'gagal_dimuat', 'website_id' => $gagal->id, 'pesan' => "Dinas lama-gagal ({$gagal->url}): Situs tidak dapat dimuat saat pengujian."],
            ['jenis' => 'tidak_diperingkat', 'website_id' => $tanpaIp->id, 'pesan' => "Dinas lama-tanpa-ip ({$tanpaIp->url}): Data belum lengkap (IP); situs tidak diperingkat."],
        ]]);

        return $snapshot->fresh();
    }

    private function buatSnapshot(): IndexSnapshot
    {
        return app(PriorityService::class)->createSnapshot('Snapshot Uji', $this->peneliti->id);
    }

    private function buatSitus(string $wilayah, string $nama, int $temuan, ?float $seluler = null, ?float $komputer = null, bool $disurvei = false, string $status = 'aktif'): Website
    {
        $instansi = Institution::create([
            'region_id' => Region::where('kode', $wilayah)->value('id'),
            'nama' => "Dinas {$nama}",
            'jenis' => $disurvei ? 'pemda' : 'perangkat_daerah',
        ]);
        $situs = Website::create([
            'institution_id' => $instansi->id,
            'url' => "https://{$nama}.example",
            'jenis' => $disurvei ? 'portal_utama' : 'perangkat_daerah',
            'disurvei' => $disurvei,
            'status' => $status,
        ]);
        Page::create(['website_id' => $situs->id, 'url' => $situs->url, 'url_norm' => $situs->url, 'tipe' => 'beranda', 'urutan' => 1]);

        $this->isiTemuan($situs, $temuan);
        $this->isiLighthouse($situs, $seluler, $komputer);

        return $situs;
    }

    private function bacaLembar(string $xlsx, int $nomor): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $xlsx);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $isi = (string) $zip->getFromName("xl/worksheets/sheet{$nomor}.xml");
        $zip->close();
        unlink($path);

        return $isi;
    }
}
