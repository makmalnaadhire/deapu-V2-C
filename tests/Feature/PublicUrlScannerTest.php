<?php

namespace Tests\Feature;

use App\Models\PublicScan;
use App\Models\User;
use App\Services\PageSpeedScannerService;
use App\Services\UrlSafetyValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class PublicUrlScannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock dns_get_record (DNS_A | DNS_AAAA) agar deterministik tanpa akses DNS publik saat pengujian.
        $this->app->bind(UrlSafetyValidator::class, static function (): UrlSafetyValidator {
            return new UrlSafetyValidator(static function (string $host): array|false {
                return match ($host) {
                    'balikpapan.go.id', 'example.com' => [
                        ['type' => 'A', 'ip' => '103.122.65.10'],
                        ['type' => 'AAAA', 'ipv6' => '2400:cb00:2048:1::c629:d7a2'],
                    ],
                    'ssrf-internal.example.org' => [
                        ['type' => 'A', 'ip' => '10.0.0.25'],
                    ],
                    'dualstack-loopback.example.org' => [
                        ['type' => 'A', 'ip' => '93.184.216.34'],
                        ['type' => 'AAAA', 'ipv6' => '::1'],
                    ],
                    'mapped-ipv6.example.org' => [
                        ['type' => 'AAAA', 'ipv6' => '::ffff:127.0.0.1'],
                    ],
                    default => false,
                };
            });
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_halaman_cek_tautan_login_dan_validasi_uuid_rute_publik(): void
    {
        $loginResponse = $this->get('/login');
        $loginResponse->assertOk();
        $loginResponse->assertSee('Cek Website Tanpa Login');
        $loginResponse->assertSee(route('cek.index'), false);

        $cekResponse = $this->get('/cek');
        $cekResponse->assertOk();
        $cekResponse->assertSee('Pindai URL Otomatis');
        $cekResponse->assertSee('Mobile (Seluler)');
        $cekResponse->assertSee('Desktop (Komputer)');
        $cekResponse->assertSee('15 sampai 40 detik');
        $cekResponse->assertSee('<html lang="id">', false);
        $cekResponse->assertSee('href="#konten-utama"', false);

        $this->get('/cek/bukan-format-uuid')->assertNotFound();
    }

    public function test_penolakan_ssrf_ipv6_lokal_userinfo_port_non_standar_dan_url_terlalu_panjang(): void
    {
        Http::fake();

        $validator = app(UrlSafetyValidator::class);

        // Port standar 80 dan 443 tetap diizinkan untuk domain publik valid.
        $this->assertSame('https://balikpapan.go.id:443/layanan', $validator->validate('https://balikpapan.go.id:443/layanan'));
        $this->assertSame('http://balikpapan.go.id:80', $validator->validate('http://balikpapan.go.id:80'));

        $unsafeUrls = [
            'http://127.0.0.1',
            'http://localhost/admin',
            'ftp://example.com/resource',
            'http://portal.local',
            'https://aplikasi.test',
            'http://192.168.1.1',
            'http://169.254.169.254/latest/meta-data/',
            'http://[::1]',
            'https://[::1]:443/panel',
            'http://[fe80::1]',
            'http://[fd12:3456::1]',
            'http://[::ffff:127.0.0.1]',
            'https://admin:rahasia@balikpapan.go.id',
            'http://operator@balikpapan.go.id',
            'http://@balikpapan.go.id',
            'http://balikpapan.go.id:8080/api',
            'https://balikpapan.go.id:8443',
            'http://balikpapan.go.id:3306',
            'https://ssrf-internal.example.org',
            'https://dualstack-loopback.example.org',
            'https://mapped-ipv6.example.org',
            'https://balikpapan.go.id/'.str_repeat('a', 2030),
        ];

        foreach ($unsafeUrls as $unsafeUrl) {
            try {
                $validator->validate($unsafeUrl);
                $this->fail("URL berbahaya seharusnya ditolak: {$unsafeUrl}");
            } catch (\InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }

        foreach ([
            'http://[::1]',
            'https://user:pass@balikpapan.go.id',
            'https://balikpapan.go.id:8443',
        ] as $blockedEndpointUrl) {
            $response = $this->postJson('/cek/scan', [
                'url' => $blockedEndpointUrl,
                'strategy' => 'mobile',
            ]);

            $response->assertStatus(422);
            $response->assertJsonStructure(['message', 'errors' => ['url']]);
        }

        Http::assertNothingSent();
        $this->assertDatabaseCount('public_scans', 0);
    }

    public function test_konversi_wita_eksklusi_cwv_filter_skor_sorting_insight_dan_header_hasil(): void
    {
        // Set waktu UTC 03:15 agar konversi Asia/Makassar (UTC+8) menghasilkan 11:15 WITA.
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 3, 15, 0, 'UTC'));
        config(['services.pagespeed.key' => 'test-psi-key-123']);

        Http::fake([
            PageSpeedScannerService::ENDPOINT.'*' => Http::response($this->fakePsiAuditClassificationPayload(), 200),
        ]);

        $response = $this->postJson('/cek/scan', [
            'url' => 'https://balikpapan.go.id',
            'strategy' => 'mobile',
        ]);

        $response->assertOk();
        $response->assertJsonPath('cached', false);

        Http::assertSent(static function (HttpClientRequest $request): bool {
            $url = $request->url();

            return str_starts_with($url, PageSpeedScannerService::ENDPOINT)
                && str_contains($url, 'url='.rawurlencode('https://balikpapan.go.id'))
                && str_contains($url, 'strategy=mobile')
                && str_contains($url, 'locale=id')
                && str_contains($url, 'category=performance')
                && str_contains($url, 'category=accessibility')
                && str_contains($url, 'category=best-practices')
                && str_contains($url, 'category=seo')
                && str_contains($url, 'key=test-psi-key-123');
        });

        $scan = PublicScan::where('uuid', (string) $response->json('uuid'))->firstOrFail();

        $this->assertSame(90, $scan->performance_score);
        $this->assertSame(74, $scan->accessibility_score);
        $this->assertSame(92, $scan->best_practices_score);
        $this->assertSame(100, $scan->seo_score);

        $perfAudits = $scan->audits_json['performance'];
        $perfIds = array_column($perfAudits, 'id');
        $perfImpacts = array_column($perfAudits, 'impact');

        // 1. Kelima ID metrik CWV utama dan audit berstatus Baik (>= 0.90) wajib dikecualikan dari tabel temuan.
        foreach ([
            'largest-contentful-paint',
            'first-contentful-paint',
            'cumulative-layout-shift',
            'total-blocking-time',
            'speed-index',
            'modern-image-formats',
        ] as $excludedId) {
            $this->assertNotContains($excludedId, $perfIds);
        }

        // 2. Urutan tegas: Kritis -> Sedang -> Ringan, lalu berdasarkan score terendah.
        $this->assertSame([
            'render-blocking-insight',
            'unused-javascript',
            'cache-insight',
            'unused-css-rules',
            'minor-third-party',
        ], $perfIds);

        $this->assertSame([
            'Kritis',
            'Kritis',
            'Sedang',
            'Sedang',
            'Ringan',
        ], $perfImpacts);

        // 3. Normalisasi satuan " md" -> " ms" dan pembersihan kalimat mati "Pelajari...".
        $this->assertSame('Est penghematan 650 ms', $perfAudits[0]['display_value']);
        $this->assertSame('Sumber daya memblokir perenderan awal halaman.', $perfAudits[0]['description']);
        $this->assertStringNotContainsStringIgnoringCase('Pelajari', $perfAudits[0]['description']);
        $this->assertStringNotContainsStringIgnoringCase('Pelajari', $perfAudits[1]['description']);
        $this->assertSame('Potensi penghematan 80 ms', $perfAudits[4]['display_value']);

        // 4. Verifikasi tampilan WITA (11:15 WITA, bukan 03:15 UTC) di /cek dan /cek/{uuid}.
        $indexHtml = (string) $this->get('/cek')->assertOk()->getContent();
        $this->assertStringContainsString('18/12/2026 11:15 WITA', $indexHtml);
        $this->assertStringNotContainsString('18/12/2026 03:15', $indexHtml);

        $showResponse = $this->get("/cek/{$scan->uuid}");
        $showResponse->assertOk();
        $showResponse->assertSee('Dipindai pada 18/12/2026 11:15 WITA');
        $showResponse->assertDontSee('18/12/2026 03:15 WITA');
        $showResponse->assertDontSee('Pindai URL Lain');
        $showResponse->assertSee('Salin Tautan Hasil');
        $showResponse->assertDontSee('Kembali ke Dasbor Utama');
        // Ambang CWV mobile pada 5 kartu CWV.
        $showResponse->assertSee('Ideal &lt;= 2,5 dtk', false);
        $showResponse->assertSee('Ideal &lt;= 1,8 dtk', false);
        $showResponse->assertSee('Ideal &lt;= 0,100', false);
        $showResponse->assertSee('Ideal &lt;= 200 ms', false);
        $showResponse->assertSee('Ideal &lt;= 3,4 dtk', false);

        // 5. Saat login sebagai peneliti, tautan "Kembali ke Dasbor Utama" hanya muncul satu kali di top bar.
        $peneliti = User::factory()->create([
            'role' => User::ROLE_PENELITI,
            'is_active' => true,
        ]);

        $penelitiHtml = (string) $this->actingAs($peneliti)->get("/cek/{$scan->uuid}")->assertOk()->getContent();
        $this->assertSame(1, substr_count($penelitiHtml, 'Kembali ke Dasbor Utama'));
    }

    public function test_ambang_cwv_desktop_sanitasi_backtick_dan_zona_waktu_global_wita(): void
    {
        $this->assertSame('Asia/Makassar', config('app.timezone'));
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 6, 30, 0, 'UTC'));

        Http::fake([
            PageSpeedScannerService::ENDPOINT.'*' => Http::response($this->fakePsiAuditClassificationPayload(), 200),
        ]);

        $desktopRes = $this->postJson('/cek/scan', [
            'url' => 'https://balikpapan.go.id',
            'strategy' => 'desktop',
        ])->assertOk();

        $desktopScan = PublicScan::where('uuid', (string) $desktopRes->json('uuid'))->firstOrFail();

        $this->assertSame('Ideal <= 1,2 dtk', $desktopScan->metrics_json['lcp']['threshold_label']);
        $this->assertSame('Ideal <= 0,9 dtk', $desktopScan->metrics_json['fcp']['threshold_label']);
        $this->assertSame('Ideal <= 0,100', $desktopScan->metrics_json['cls']['threshold_label']);
        $this->assertSame('Ideal <= 150 ms', $desktopScan->metrics_json['tbt']['threshold_label']);
        $this->assertSame('Ideal <= 1,3 dtk', $desktopScan->metrics_json['speed_index']['threshold_label']);

        // Backtick Markdown pada judul dan deskripsi audit wajib dibersihkan.
        $a11yAudits = collect($desktopScan->audits_json['accessibility'])->keyBy('id');
        $this->assertSame(
            'Elemen gambar tidak memiliki width dan height yang jelas',
            $a11yAudits['image-alt']['title']
        );
        $this->assertStringNotContainsString('`', $a11yAudits['image-alt']['title']);
        $this->assertStringNotContainsString('`', $a11yAudits['image-alt']['description']);

        $showDesktop = $this->get("/cek/{$desktopScan->uuid}");
        $showDesktop->assertOk();
        $showDesktop->assertSee('Ideal &lt;= 1,2 dtk', false);
        $showDesktop->assertSee('Ideal &lt;= 0,9 dtk', false);
        $showDesktop->assertSee('Ideal &lt;= 0,100', false);
        $showDesktop->assertSee('Ideal &lt;= 150 ms', false);
        $showDesktop->assertSee('Ideal &lt;= 1,3 dtk', false);
        $showDesktop->assertDontSee('Ideal &lt;= 2,5 dtk', false);
        $showDesktop->assertSee('Elemen gambar tidak memiliki width dan height yang jelas');
        $showDesktop->assertDontSee('`width`');

        // Verifikasi default Nama Snapshot di /snapshot otomatis memakai waktu WITA (06:30 UTC -> 14:30 WITA).
        $peneliti = User::factory()->create([
            'role' => User::ROLE_PENELITI,
            'is_active' => true,
        ]);

        $snapshotPage = $this->actingAs($peneliti)->get('/snapshot');
        $snapshotPage->assertOk();
        $snapshotPage->assertSee('Snapshot Evaluasi 18/12/2026 14:30');
        $snapshotPage->assertSee('Waktu (WITA)');
    }

    public function test_deduplikasi_sepuluh_menit_untuk_normalized_url_dan_strategy_sama(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 4, 0, 0, 'UTC'));

        Http::fake([
            PageSpeedScannerService::ENDPOINT.'*' => Http::response($this->fakePsiAuditClassificationPayload(), 200),
        ]);

        $first = $this->postJson('/cek/scan', [
            'url' => 'https://balikpapan.go.id/',
            'strategy' => 'mobile',
        ])->assertOk();

        $firstUuid = (string) $first->json('uuid');
        $first->assertJsonPath('cached', false);
        Http::assertSentCount(1);

        // URL ternormalisasi identik (huruf besar, port 443 bawaan, tanpa trailing slash) dalam < 10 menit memakai cache DB.
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 4, 5, 0, 'UTC'));
        $second = $this->postJson('/cek/scan', [
            'url' => 'https://BALIKPAPAN.GO.ID:443',
            'strategy' => 'mobile',
        ])->assertOk();

        $second->assertJsonPath('uuid', $firstUuid);
        $second->assertJsonPath('cached', true);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('public_scans', 1);

        // Strategi berbeda (desktop) tetap memicu pemindaian baru.
        $desktopScan = $this->postJson('/cek/scan', [
            'url' => 'https://balikpapan.go.id',
            'strategy' => 'desktop',
        ])->assertOk();

        $desktopScan->assertJsonPath('cached', false);
        $this->assertNotSame($firstUuid, (string) $desktopScan->json('uuid'));
        Http::assertSentCount(2);

        // Setelah lewat 10 menit, pemindaian mobile dijalankan ulang ke PSI API.
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 4, 16, 0, 'UTC'));
        $afterWindow = $this->postJson('/cek/scan', [
            'url' => 'https://balikpapan.go.id',
            'strategy' => 'mobile',
        ])->assertOk();

        $afterWindow->assertJsonPath('cached', false);
        $this->assertNotSame($firstUuid, (string) $afterWindow->json('uuid'));
        Http::assertSentCount(3);
    }

    public function test_penanganan_gagal_dan_tidak_membocorkan_api_key_ke_json_database_maupun_log(): void
    {
        $secretKey = 'RAHASIA-PSI-KEY-987654';
        config(['services.pagespeed.key' => $secretKey]);
        Log::spy();

        $callCount = 0;

        Http::fake(static function () use (&$callCount, $secretKey) {
            $callCount++;

            if ($callCount === 1) {
                return Http::response(['error' => ['message' => 'Internal Server Error']], 500);
            }

            if ($callCount === 2) {
                throw new ConnectionException(
                    "cURL error 28: Operation timed out for https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=https%3A%2F%2Fbalikpapan.go.id&key={$secretKey}"
                );
            }

            throw new RuntimeException(
                "Transport error while calling https://www.googleapis.com/pagespeedonline/v5/runPagespeed?key={$secretKey}&strategy=mobile"
            );
        });

        $http500 = $this->postJson('/cek/scan', [
            'url' => 'https://balikpapan.go.id',
            'strategy' => 'desktop',
        ])->assertStatus(502);

        $this->assertStringNotContainsString($secretKey, $http500->getContent());

        $timeoutRes = $this->postJson('/cek/scan', [
            'url' => 'https://example.com',
            'strategy' => 'mobile',
        ])->assertStatus(502);

        $this->assertStringContainsString('Waktu pemindaian habis', (string) $timeoutRes->json('message'));
        $this->assertStringNotContainsString($secretKey, $timeoutRes->getContent());

        $transportRes = $this->postJson('/cek/scan', [
            'url' => 'https://example.com',
            'strategy' => 'desktop',
        ])->assertStatus(502);

        $this->assertStringNotContainsString($secretKey, $transportRes->getContent());

        // Pastikan seluruh baris error_message di database bebas dari API key.
        foreach (PublicScan::all() as $row) {
            $this->assertStringNotContainsString($secretKey, (string) $row->error_message);
        }

        // Pastikan panggilan Log::warning tidak pernah memuat API key mentah.
        Log::shouldHaveReceived('warning')->withArgs(static function (string $message, array $context = []) use ($secretKey): bool {
            return ! str_contains($message, $secretKey)
                && ! str_contains((string) json_encode($context), $secretKey);
        })->twice();
    }

    public function test_escaping_xss_aman_pada_seluruh_output_psi_dan_bebas_raw_html(): void
    {
        Http::fake([
            PageSpeedScannerService::ENDPOINT.'*' => Http::response([
                'lighthouseResult' => [
                    'categories' => [
                        'performance' => [
                            'score' => 0.65,
                            'auditRefs' => [
                                ['id' => 'xss-perf-audit', 'weight' => 0],
                            ],
                        ],
                        'accessibility' => [
                            'score' => 0.70,
                            'auditRefs' => [
                                ['id' => 'xss-a11y-audit', 'weight' => 10],
                            ],
                        ],
                        'best-practices' => ['score' => 0.90, 'auditRefs' => []],
                        'seo' => ['score' => 0.95, 'auditRefs' => []],
                    ],
                    'audits' => [
                        'xss-perf-audit' => [
                            'id' => 'xss-perf-audit',
                            'title' => '<script>alert("xss-perf")</script>',
                            'description' => 'Payload berbahaya <img src=x onerror=alert(1)>.',
                            'displayValue' => '<svg onload=alert(2)> 400 md',
                            'score' => 0.30,
                            'scoreDisplayMode' => 'numeric',
                        ],
                        'xss-a11y-audit' => [
                            'id' => 'xss-a11y-audit',
                            'title' => '<iframe src="javascript:alert(3)"></iframe>',
                            'description' => 'Deskripsi <script>window.pwn=1</script>',
                            'score' => 0,
                            'scoreDisplayMode' => 'binary',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $res = $this->postJson('/cek/scan', [
            'url' => 'https://balikpapan.go.id',
            'strategy' => 'mobile',
        ])->assertOk();

        $html = (string) $this->get('/cek/'.$res->json('uuid'))->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert("xss-perf")</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringNotContainsString('<svg onload=alert(2)>', $html);
        $this->assertStringNotContainsString('<iframe src="javascript:alert(3)"></iframe>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;xss-perf&quot;)&lt;/script&gt;', $html);
        $this->assertStringContainsString('400 ms', $html);

        foreach ([
            resource_path('views/cek/index.blade.php'),
            resource_path('views/cek/show.blade.php'),
            resource_path('views/components/public-scanner-layout.blade.php'),
        ] as $bladeFile) {
            $source = (string) file_get_contents($bladeFile);
            $this->assertStringNotContainsString('{!!', $source);
            $this->assertStringNotContainsString('x-html', $source);
        }
    }

    public function test_rate_limiting_membatasi_maksimal_lima_permintaan_per_sepuluh_menit(): void
    {
        Http::fake();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $res = $this->postJson('/cek/scan', [
                'url' => 'http://localhost',
                'strategy' => 'mobile',
            ]);
            $res->assertStatus(422);
        }

        $throttledResponse = $this->postJson('/cek/scan', [
            'url' => 'http://localhost',
            'strategy' => 'mobile',
        ]);

        $throttledResponse->assertStatus(429);
    }

    /**
     * @return array<string, mixed>
     */
    private function fakePsiAuditClassificationPayload(): array
    {
        return [
            'lighthouseResult' => [
                'categories' => [
                    'performance' => [
                        'id' => 'performance',
                        'score' => 0.895,
                        'auditRefs' => [
                            ['id' => 'largest-contentful-paint', 'weight' => 25, 'group' => 'metrics'],
                            ['id' => 'first-contentful-paint', 'weight' => 10, 'group' => 'metrics'],
                            ['id' => 'cumulative-layout-shift', 'weight' => 25, 'group' => 'metrics'],
                            ['id' => 'total-blocking-time', 'weight' => 30, 'group' => 'metrics'],
                            ['id' => 'speed-index', 'weight' => 10, 'group' => 'metrics'],
                            ['id' => 'modern-image-formats', 'weight' => 0, 'group' => 'diagnostics'],
                            ['id' => 'minor-third-party', 'weight' => 0, 'group' => 'diagnostics'],
                            ['id' => 'unused-css-rules', 'weight' => 0, 'group' => 'diagnostics'],
                            ['id' => 'cache-insight', 'weight' => 0, 'group' => 'insights'],
                            ['id' => 'unused-javascript', 'weight' => 0, 'group' => 'diagnostics'],
                            ['id' => 'render-blocking-insight', 'weight' => 0, 'group' => 'insights'],
                        ],
                    ],
                    'accessibility' => [
                        'id' => 'accessibility',
                        'score' => 0.744,
                        'auditRefs' => [
                            ['id' => 'color-contrast', 'weight' => 7],
                            ['id' => 'image-alt', 'weight' => 10],
                            ['id' => 'aria-allowed-attr', 'weight' => 10],
                        ],
                    ],
                    'best-practices' => [
                        'id' => 'best-practices',
                        'score' => 0.92,
                        'auditRefs' => [],
                    ],
                    'seo' => [
                        'id' => 'seo',
                        'score' => 1.0,
                        'auditRefs' => [],
                    ],
                ],
                'audits' => [
                    // Metrik CWV berstatus buruk (< 0.90) tetap harus masuk metrics_json namun dikecualikan dari tabel temuan.
                    'largest-contentful-paint' => [
                        'id' => 'largest-contentful-paint',
                        'title' => 'Largest Contentful Paint',
                        'numericValue' => 4200.0,
                        'displayValue' => '4,2 dtk',
                        'score' => 0.40,
                        'scoreDisplayMode' => 'numeric',
                    ],
                    'first-contentful-paint' => [
                        'id' => 'first-contentful-paint',
                        'title' => 'First Contentful Paint',
                        'numericValue' => 2100.0,
                        'displayValue' => '2,1 dtk',
                        'score' => 0.78,
                        'scoreDisplayMode' => 'numeric',
                    ],
                    'cumulative-layout-shift' => [
                        'id' => 'cumulative-layout-shift',
                        'title' => 'Cumulative Layout Shift',
                        'numericValue' => 0.045,
                        'displayValue' => '0,045',
                        'score' => 0.98,
                        'scoreDisplayMode' => 'numeric',
                    ],
                    'total-blocking-time' => [
                        'id' => 'total-blocking-time',
                        'title' => 'Total Blocking Time',
                        'numericValue' => 310.0,
                        'displayValue' => "310\u{00A0}md",
                        'score' => 0.65,
                        'scoreDisplayMode' => 'numeric',
                    ],
                    'speed-index' => [
                        'id' => 'speed-index',
                        'title' => 'Speed Index',
                        'numericValue' => 3600.0,
                        'displayValue' => '3,6 dtk',
                        'score' => 0.84,
                        'scoreDisplayMode' => 'numeric',
                    ],
                    // Skor >= 0.90 (Baik): wajib dikecualikan dari tabel temuan.
                    'modern-image-formats' => [
                        'id' => 'modern-image-formats',
                        'title' => 'Sajikan gambar dalam format generasi terbaru',
                        'description' => 'Format WebP dan AVIF memberikan kompresi lebih baik.',
                        'displayValue' => 'Potensi penghematan 15 KiB',
                        'score' => 0.92,
                        'scoreDisplayMode' => 'metricSavings',
                    ],
                    // Ringan (0.75 <= score < 0.90, penghematan kecil) + NBSP "md".
                    'minor-third-party' => [
                        'id' => 'minor-third-party',
                        'title' => 'Kurangi dampak skrip pihak ketiga minor',
                        'description' => 'Skrip eksternal membebani jaringan.',
                        'displayValue' => "Potensi penghematan 80\u{00A0}md",
                        'score' => 0.82,
                        'scoreDisplayMode' => 'numeric',
                        'details' => ['overallSavingsMs' => 80.0],
                    ],
                    // Sedang (0.50 <= score < 0.75).
                    'unused-css-rules' => [
                        'id' => 'unused-css-rules',
                        'title' => 'Kurangi aturan CSS yang tidak digunakan',
                        'description' => 'Tunda pemuatan lembar gaya non-kritis.',
                        'displayValue' => 'Potensi penghematan 180 md',
                        'score' => 0.62,
                        'scoreDisplayMode' => 'metricSavings',
                        'details' => ['overallSavingsMs' => 180.0],
                    ],
                    // Audit *-insight dengan skor biner 0 namun metricSavings kecil (< 500 ms) -> wajib Sedang (bukan Kritis).
                    'cache-insight' => [
                        'id' => 'cache-insight',
                        'title' => 'Gunakan masa pakai cache yang efisien',
                        'description' => 'Masa pakai cache yang panjang mempercepat kunjungan ulang. [Pelajari cara mengatur cache HTTP](https://developer.chrome.com/docs/lighthouse/performance/uses-long-cache-ttl/).',
                        'displayValue' => 'Est penghematan 98 KiB',
                        'score' => 0,
                        'scoreDisplayMode' => 'metricSavings',
                        'metricSavings' => ['LCP' => 100, 'FCP' => 0, 'TBT' => 0],
                    ],
                    // Kritis (score 0.35 < 0.50) + kalimat mati "Pelajari cara..." tanpa Markdown.
                    'unused-javascript' => [
                        'id' => 'unused-javascript',
                        'title' => 'Kurangi JavaScript yang tidak terpakai',
                        'description' => 'Kurangi kode JS yang tidak dijalankan saat halaman dimuat. Pelajari cara mengurangi ukuran bundel JavaScript.',
                        'displayValue' => 'Potensi penghematan 540 md',
                        'score' => 0.35,
                        'scoreDisplayMode' => 'metricSavings',
                        'details' => ['overallSavingsMs' => 540.0],
                    ],
                    // Audit *-insight dengan LCP >= 500 ms -> Kritis (score 0.0, harus di urutan ke-1 sebelum score 0.35).
                    'render-blocking-insight' => [
                        'id' => 'render-blocking-insight',
                        'title' => 'Permintaan pemblokir perenderan',
                        'description' => 'Sumber daya memblokir perenderan awal halaman. [Pelajari lebih lanjut tentang permintaan pemblokir render](https://developer.chrome.com/docs/lighthouse/performance/render-blocking-resources/).',
                        'displayValue' => 'Est penghematan 650 md',
                        'score' => 0,
                        'scoreDisplayMode' => 'metricSavings',
                        'metricSavings' => ['LCP' => 650, 'FCP' => 520, 'TBT' => 0],
                    ],
                    'color-contrast' => [
                        'id' => 'color-contrast',
                        'title' => 'Rasio kontras warna teks belum memadai',
                        'description' => 'Teks kontras rendah menyulitkan keterbacaan pengguna. [Pelajari lebih lanjut tentang kontras warna](https://dequeuniversity.com/rules/axe/4.9/color-contrast).',
                        'score' => 0,
                        'scoreDisplayMode' => 'binary',
                        'details' => [
                            'debugData' => ['impact' => 'serious'],
                            'items' => [['node' => 'p.sub']],
                        ],
                    ],
                    'image-alt' => [
                        'id' => 'image-alt',
                        'title' => 'Elemen gambar tidak memiliki `width` dan `height` yang jelas',
                        'description' => 'Atribut `width`, `height`, dan `alt` wajib disediakan bagi pembaca layar dan kestabilan tata letak.',
                        'score' => 0,
                        'scoreDisplayMode' => 'binary',
                        'details' => [
                            'debugData' => ['impact' => 'critical'],
                            'items' => [['node' => 'img.hero']],
                        ],
                    ],
                    'aria-allowed-attr' => [
                        'id' => 'aria-allowed-attr',
                        'title' => 'Atribut ARIA sesuai peran elemen',
                        'description' => 'Semua atribut ARIA valid.',
                        'score' => 1,
                        'scoreDisplayMode' => 'binary',
                    ],
                ],
            ],
        ];
    }
}
