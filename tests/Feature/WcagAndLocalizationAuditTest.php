<?php

namespace Tests\Feature;

use App\Models\PublicScan;
use App\Models\User;
use App\Models\Website;
use App\Services\PriorityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WcagAndLocalizationAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_seluruh_halaman_utama_memenuhi_aturan_wcag_21_aa_dan_bahasa_indonesia(): void
    {
        $this->seed(DatabaseSeeder::class);

        $peneliti = User::where('email', 'peneliti@deapu.id')->firstOrFail();
        $portalUtama = Website::where('disurvei', true)->firstOrFail();

        // Buat 1 snapshot agar /dashboard, /prioritas, /simulasi, /laporan merender grafik & tabel lengkap
        app(PriorityService::class)->createSnapshot('Snapshot Audit WCAG', $peneliti->id);

        $completedScan = $this->makeScan();
        $failedScan = $this->makeScan(['status' => PublicScan::STATUS_FAILED, 'error_message' => 'Situs tidak merespons.']);

        $publicRoutes = [
            '/',
            '/login',
            '/survei/'.$portalUtama->survey_token,
            '/cek',
            '/cek/'.$completedScan->uuid,
            '/cek/'.$failedScan->uuid,
        ];

        $authenticatedRoutes = [
            '/dashboard',
            '/prioritas',
            '/simulasi',
            '/situs/'.$portalUtama->id,
            '/laporan',
            '/metodologi',
            '/profile',
            '/kelola/wilayah',
            '/kelola/instansi',
            '/kelola/situs',
            '/kelola/halaman',
            '/impor/audit',
            '/impor/lighthouse',
            '/impor/survei',
            '/verifikasi',
            '/statistik',
            '/snapshot',
            '/pengguna',
        ];

        foreach ($publicRoutes as $route) {
            $html = (string) $this->get($route)->assertOk()->getContent();
            $this->assertWcagInvariants($route, $html);
        }

        foreach ($authenticatedRoutes as $route) {
            $html = (string) $this->actingAs($peneliti)->get($route)->assertOk()->getContent();
            $this->assertWcagInvariants($route, $html);
        }

        // Pastikan setiap <canvas> Chart.js pada /dashboard memiliki tabel data alternatif ber-caption & scope="col"
        $dashboardHtml = (string) $this->actingAs($peneliti)->get('/dashboard')->assertOk()->getContent();
        $canvasCount = substr_count($dashboardHtml, '<canvas');
        $this->assertSame(3, $canvasCount);
        $this->assertGreaterThanOrEqual(3, substr_count($dashboardHtml, '<caption'));
        $this->assertGreaterThanOrEqual(3, substr_count($dashboardHtml, 'scope="col"'));
    }

    public function test_sidebar_seluler_inert_saat_tertutup_dan_menu_akun_berpola_disclosure(): void
    {
        $this->seed(DatabaseSeeder::class);
        $peneliti = User::where('email', 'peneliti@deapu.id')->firstOrFail();

        $html = (string) $this->actingAs($peneliti)->get('/metodologi')->assertOk()->getContent();

        // Sidebar off-canvas tidak boleh bisa difokus saat tertutup (WCAG 2.4.3, 2.4.7)
        $this->assertStringContainsString('x-data="deapuShell"', $html);
        $this->assertStringContainsString(':inert="sidebarHidden"', $html);
        $this->assertStringContainsString(':inert="sidebarOpen && ! isDesktop"', $html);
        $this->assertStringContainsString('x-ref="sidebarToggle"', $html);
        $this->assertStringContainsString('x-ref="sidebarClose"', $html);

        // Menu akun tanpa navigasi panah tidak boleh mengklaim role="menu" (WCAG 4.1.2)
        $this->assertStringNotContainsString('role="menu"', $html);
        $this->assertStringNotContainsString('role="menuitem"', $html);
        $this->assertStringContainsString('aria-controls="menu-akun-sidebar"', $html);
    }

    public function test_form_menampilkan_ringkasan_galat_terfokus_dan_menautkan_kolom_bergalat(): void
    {
        $this->seed(DatabaseSeeder::class);
        $peneliti = User::where('email', 'peneliti@deapu.id')->firstOrFail();

        // Form kelola: ringkasan galat + aria-invalid + aria-describedby (WCAG 3.3.1, 3.3.3, 4.1.2)
        $html = (string) $this->actingAs($peneliti)
            ->from('/kelola/instansi/tambah')
            ->followingRedirects()
            ->post('/kelola/instansi', ['region_id' => '', 'nama' => '', 'jenis' => 'pemda'])
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="ringkasan-galat"', $html);
        $this->assertStringContainsString('tabindex="-1"', $html);
        $this->assertStringContainsString('href="#nama"', $html);
        $this->assertStringContainsString('href="#region_id"', $html);
        $this->assertMatchesRegularExpression('/name="nama"[^>]*aria-invalid="true"[^>]*aria-describedby="nama-error"/', $html);
        $this->assertStringContainsString('id="nama-error"', $html);

        // Impor CSV tanpa berkas: tautan ringkasan menuju kontrol berkas
        $html = (string) $this->actingAs($peneliti)
            ->from('/impor/audit')
            ->followingRedirects()
            ->post('/impor/audit/pratinjau', [])
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('href="#berkas_csv"', $html);
        $this->assertStringContainsString('id="berkas_csv-error"', $html);
        $this->assertMatchesRegularExpression('/id="berkas_csv"[^>]*aria-invalid="true"/s', $html);

        // Survei publik tahap lanjut: kelompok radio bergalat ditautkan dan diberi aria-invalid
        $portal = Website::where('disurvei', true)->firstOrFail();
        $html = (string) $this->from('/survei/'.$portal->survey_token)
            ->followingRedirects()
            ->post('/survei/'.$portal->survey_token, [
                'persetujuan' => '1',
                'usia_minimal_17' => 'ya',
                'berkepentingan' => 'ya',
            ])
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="ringkasan-galat"', $html);
        $this->assertStringContainsString('href="#perangkat_seluler"', $html);
        $this->assertStringContainsString('href="#nielsen_1_1"', $html);
        $this->assertMatchesRegularExpression('/id="perangkat_seluler"[^>]*aria-invalid="true"[^>]*aria-describedby="galat-perangkat"/', $html);
        $this->assertStringContainsString('id="galat-perangkat"', $html);
        $this->assertStringContainsString('aria-describedby="galat-nielsen-1"', $html);
        $this->assertStringContainsString('id="galat-nielsen-1"', $html);
    }

    public function test_pemindai_publik_mengumumkan_status_dan_hasil_dapat_difokus(): void
    {
        $html = (string) $this->get('/cek')->assertOk()->getContent();

        // Wilayah status persisten; penghitung detik tidak lagi berada dalam aria-live (WCAG 4.1.3)
        $this->assertStringContainsString('<p role="status" class="sr-only" x-text="announcement"></p>', $html);
        $this->assertStringNotContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString(':aria-invalid="errorMessage !== \'\' ? \'true\' : null"', $html);
        $this->assertStringContainsString('id="galat-url-publik"', $html);

        $scan = $this->makeScan();
        $html = (string) $this->get('/cek/'.$scan->uuid)->assertOk()->getContent();

        // Judul hasil dapat menerima fokus terprogram (WCAG 2.4.3)
        $this->assertMatchesRegularExpression('/<h1 id="judul-hasil-pindai"\s+x-ref="judulHasil"\s+tabindex="-1"/', $html);
        // Bilah skor statis disembunyikan; angka skor sudah tertulis
        $this->assertStringNotContainsString('role="progressbar"', $html);
        // Pengumuman salin berada di luar tombol
        $this->assertStringNotContainsString('<span aria-live="polite" x-text="copied', $html);
        $this->assertStringContainsString('<p role="status" class="sr-only" x-text="copied', $html);
        // Panel tab dapat dijangkau keyboard
        $this->assertSame(3, preg_match_all('/role="tabpanel"\s+tabindex="0"/', $html));
    }

    public function test_simulasi_mengumumkan_hasil_dan_pemilih_snapshot_tidak_berpindah_otomatis(): void
    {
        $this->seed(DatabaseSeeder::class);
        $peneliti = User::where('email', 'peneliti@deapu.id')->firstOrFail();
        $snapshot = app(PriorityService::class)->createSnapshot('Snapshot Simulasi', $peneliti->id);

        $html = (string) $this->actingAs($peneliti)->get('/simulasi')->assertOk()->getContent();

        // Ringkasan hasil simulasi lewat wilayah status (WCAG 4.1.3)
        $this->assertStringContainsString('<p role="status" class="sr-only" x-text="announcement"></p>', $html);
        // Slider menyebut nilai bermakna, termasuk mode setara 33,3% (WCAG 4.1.2)
        $this->assertSame(3, substr_count($html, ':aria-valuetext="weightText('));
        // Preset adalah tombol toggle (WCAG 4.1.2)
        $this->assertSame(4, substr_count($html, ':aria-pressed="(activePreset === '));
        // Perubahan peringkat tidak hanya disampaikan lewat warna (WCAG 1.4.1)
        $this->assertStringContainsString('x-text="deltaText(row.delta_peringkat)"', $html);

        // Mengganti pilihan tidak memicu navigasi (WCAG 3.2.2)
        foreach (['/simulasi', '/laporan', '/statistik', '/situs/'.$snapshot->websiteScores()->first()->website_id] as $route) {
            $page = (string) $this->actingAs($peneliti)->get($route)->assertOk()->getContent();
            $this->assertStringNotContainsString('onchange=', $page, "Rute {$route} tidak boleh mengirim form saat pilihan berubah.");
            $this->assertStringContainsString('>Tampilkan</button>', $page);
        }
    }

    private function makeScan(array $overrides = []): PublicScan
    {
        return PublicScan::create(array_merge([
            'url' => 'https://contoh-portal.go.id',
            'strategy' => PublicScan::STRATEGY_MOBILE,
            'status' => PublicScan::STATUS_COMPLETED,
            'performance_score' => 45,
            'accessibility_score' => 72,
            'best_practices_score' => 92,
            'seo_score' => 100,
            'metrics_json' => [],
            'audits_json' => [
                'performance' => [['id' => 'render-blocking-resources', 'title' => 'Hapus sumber daya pemblokir render', 'impact' => 'Serius', 'description' => 'Uji', 'display_value' => '1,2 dtk']],
                'accessibility' => [['id' => 'color-contrast', 'title' => 'Kontras warna kurang', 'impact' => 'Sedang', 'description' => 'Uji', 'items_count' => 3]],
            ],
        ], $overrides));
    }

    private function assertWcagInvariants(string $route, string $html): void
    {
        // 1. lang="id"
        $this->assertStringContainsString('<html lang="id">', $html, "Rute {$route} harus memiliki lang=\"id\".");

        // 2. Skip-to-content link
        $hasSkipLink = str_contains($html, 'href="#konten-utama"') || str_contains($html, 'href="#konten-survei"');
        $this->assertTrue($hasSkipLink, "Rute {$route} harus memiliki tautan skip-to-content.");

        // 3. Hindari kelas warna abu-abu kontras rendah (< 4,5:1) pada latar putih
        $this->assertDoesNotMatchRegularExpression(
            '/\btext-(?:gray|slate)-[345]00\b/',
            $html,
            "Rute {$route} tidak boleh memakai kelas warna kontras rendah."
        );

        // 4. Tidak ada karakter em dash pada teks antarmuka maupun <title> (antislop R-02)
        $this->assertStringNotContainsString('—', $html, "Rute {$route} tidak boleh memuat karakter em dash.");

        // 5. Batas kontrol form wajib memakai token border-control (>= 3:1), bukan hairline/slate pucat (WCAG 1.4.11)
        $this->assertDoesNotMatchRegularExpression(
            '/<(?:input|select|textarea)\b[^>]*\bborder-(?:hairline|slate-[345]00)\b/',
            $html,
            "Rute {$route} memiliki kontrol form dengan batas kontras rendah."
        );

        // 6. Struktur heading berurutan (wajib ada h1 dan tidak boleh melompat level seperti h1 -> h3)
        preg_match_all('/<h([1-6])\b/i', $html, $matches);
        $levels = array_map('intval', $matches[1]);
        $this->assertNotEmpty($levels, "Rute {$route} harus memiliki minimal satu heading.");
        $this->assertSame(1, $levels[0], "Rute {$route} harus memulai struktur heading dari <h1>.");

        for ($i = 1; $i < count($levels); $i++) {
            $this->assertLessThanOrEqual(
                $levels[$i - 1] + 1,
                $levels[$i],
                "Rute {$route} melompati level heading dari h{$levels[$i - 1]} ke h{$levels[$i]}."
            );
        }
    }
}
