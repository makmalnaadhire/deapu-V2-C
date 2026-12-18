<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UxBetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_saklar_kurangi_animasi_ada_di_semua_layout_dengan_skrip_kelas_di_head(): void
    {
        $this->seed(DatabaseSeeder::class);
        $peneliti = User::where('email', 'peneliti@deapu.id')->firstOrFail();
        $portal = Website::where('disurvei', true)->firstOrFail();

        $publik = ['/', '/login', '/cek'];
        $masuk = ['/dashboard', '/prioritas', '/simulasi'];

        $periksa = function (string $html, string $url, bool $denganSaklar = true): void {
            $head = substr($html, 0, strpos($html, '</head>'));

            // Skrip kelas html.kurangi-gerak dipasang di <head> sebelum CSS dimuat (tanpa kedipan animasi)
            $posSkrip = strpos($head, "classList.add('kurangi-gerak')");
            $this->assertNotFalse($posSkrip, "Skrip kelas gerak tidak ada di <head> {$url}");
            $this->assertStringContainsString("localStorage.getItem('deapu-kurangi-gerak')", $head);
            $this->assertStringContainsString('prefers-reduced-motion: reduce', $head);
            $this->assertLessThan(strpos($head, 'rel="stylesheet"'), $posSkrip, "Skrip gerak harus mendahului CSS di {$url}");

            if (! $denganSaklar) {
                return;
            }

            // Saklar berupa tombol role="switch" dengan label teks terlihat, 44px, dan fokus terlihat
            $this->assertSame(1, substr_count($html, 'role="switch"'), "Saklar gerak tidak tunggal di {$url}");
            $this->assertMatchesRegularExpression(
                '/<button type="button"\s+role="switch"\s+aria-checked="false"[^>]*class="[^"]*min-h-\[44px\][^"]*focus-visible:ring-2[^"]*">\s*<span>Kurangi animasi<\/span>/',
                $html,
                "Saklar gerak tidak lengkap di {$url}"
            );
            // Wilayah status untuk pengumuman "Animasi dikurangi" / "Animasi diaktifkan"
            $this->assertStringContainsString('<span role="status" class="sr-only" x-text="pengumuman"></span>', $html);
        };

        foreach ($publik as $url) {
            $periksa((string) $this->get($url)->assertOk()->getContent(), $url);
        }

        // Layout survei publik tidak memiliki saklar, tetapi tetap menghormati pilihan yang tersimpan
        $periksa((string) $this->get('/survei/'.$portal->survey_token)->assertOk()->getContent(), '/survei', false);

        $this->actingAs($peneliti);
        foreach ($masuk as $url) {
            $periksa((string) $this->get($url)->assertOk()->getContent(), $url);
        }

        // Aturan CSS kelas setara dengan blok media query yang tetap dipertahankan
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $css);
        $this->assertMatchesRegularExpression('/html\.kurangi-gerak \*::after \{\s*animation-duration: 0\.01ms !important;\s*animation-iteration-count: 1 !important;\s*transition-duration: 0\.01ms !important;\s*scroll-behavior: auto !important;/', $css);
    }
}
