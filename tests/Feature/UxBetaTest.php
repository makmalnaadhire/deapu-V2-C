<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Services\PriorityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MengisiMetrikSintetis;
use Tests\TestCase;

class UxBetaTest extends TestCase
{
    use MengisiMetrikSintetis;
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

    public function test_simulasi_menandai_perubahan_peringkat_dengan_teks_dan_menyediakan_saringan(): void
    {
        $this->seed(DatabaseSeeder::class);
        $peneliti = User::where('email', 'peneliti@deapu.id')->firstOrFail();
        $this->isiMetrikSemuaSitusAktif();
        app(PriorityService::class)->createSnapshot('Snapshot Simulasi', $peneliti->id);
        $html = (string) $this->actingAs($peneliti)->get('/simulasi')->assertOk()->getContent();

        // Saringan berlabel eksplisit dan setinggi 44px
        $this->assertMatchesRegularExpression('/<label for="saring-berubah" class="[^"]*min-h-\[44px\][^"]*">\s*<input id="saring-berubah"\s+type="checkbox"\s+x-model="hanyaBerubah"/', $html);
        $this->assertStringContainsString('Hanya tampilkan yang berubah', $html);
        $this->assertStringContainsString('x-for="row in barisTampil"', $html);
        $this->assertStringContainsString('Tidak ada portal yang berubah peringkat pada bobot ini.', $html);

        // Penanda tidak hanya warna: teks terlihat (Naik/Turun/Tetap) dan ikon panah, ditambah latar baris
        $this->assertStringContainsString('<th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Perubahan</th>', $html);
        $this->assertStringContainsString('<span x-text="deltaText(row.delta_peringkat)"></span>', $html);
        $this->assertSame(2, substr_count($html, '<svg x-show="row.delta_peringkat'));
        $this->assertStringContainsString(':class="kelasBaris(row.delta_peringkat)"', $html);
        $this->assertStringNotContainsString('class="sr-only" x-text="deltaText', $html);

        $js = file_get_contents(resource_path('js/app.js'));
        foreach (['return `Naik ${delta}`;', 'return `Turun ${Math.abs(delta)}`;', "return 'Tetap';", "return 'bg-warning-bg';", "return 'bg-pass-bg';"] as $potongan) {
            $this->assertStringContainsString($potongan, $js);
        }
        $this->assertStringContainsString('this.rows.filter((row) => row.delta_peringkat !== 0)', $js);
    }
    public function test_kolom_nama_menempel_di_tabel_prioritas_dan_snapshot(): void
    {
        $this->seed(DatabaseSeeder::class);
        $peneliti = User::where('email', 'peneliti@deapu.id')->firstOrFail();
        $this->isiMetrikSemuaSitusAktif();
        app(PriorityService::class)->createSnapshot('Snapshot Tabel', $peneliti->id);
        $this->actingAs($peneliti);

        $sel = 'sticky left-0 z-10 bg-paper shadow-[inset_-1px_0_0_var(--color-hairline)]';
        $judul = 'sticky left-0 z-10 bg-slate-50 shadow-[inset_-1px_0_0_var(--color-hairline)]';

        foreach (['/prioritas', '/snapshot'] as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();

            // Region tabel tetap dapat difokus dan digulir dengan keyboard
            preg_match_all('/<div class="overflow-x-auto[^"]*" tabindex="0" role="region" aria-labelledby="[^"]+">/', $html, $region);
            $this->assertNotEmpty($region[0], "Region tabel hilang di {$url}");

            // Setiap sel nama baris menempel kiri dengan latar paper dan batas kanan hairline
            preg_match_all('/<th scope="row" class="([^"]+)"/', $html, $barisNama);
            $this->assertNotEmpty($barisNama[1], "Tidak ada sel nama baris di {$url}");
            foreach ($barisNama[1] as $kelas) {
                $this->assertStringContainsString($sel, $kelas, "Sel nama tidak menempel di {$url}");
            }
            $this->assertGreaterThanOrEqual(1, substr_count($html, '<th scope="col" class="'.$judul));
        }
    }
    public function test_survei_menampilkan_penghitung_butir_dan_ringkasan_galat_klien(): void
    {
        $this->seed(DatabaseSeeder::class);
        $portal = Website::where('disurvei', true)->firstOrFail();
        $html = (string) $this->get('/survei/'.$portal->survey_token)->assertOk()->getContent();

        // Bilah penghitung menempel di bawah, teks biasa tanpa wilayah live
        $this->assertMatchesRegularExpression('/<div data-bilah-survei class="sticky bottom-0[^"]*">/', $html);
        $this->assertMatchesRegularExpression('/<span x-text="terjawab">0<\/span> dari 28 butir terjawab/', $html);
        $bilah = substr($html, strpos($html, 'data-bilah-survei'), 1200);
        $this->assertStringNotContainsString('aria-live', $bilah);
        $this->assertStringNotContainsString('role="status"', $bilah);
        $this->assertMatchesRegularExpression('/<button type="submit"\s+class="[^"]*min-h-\[44px\][^"]*focus-visible:ring-2[^"]*">\s*Kirim Jawaban\s*<\/button>/', $bilah);

        // Ringkasan galat klien: dapat difokus, berisi tautan "<kode> belum dijawab"
        $this->assertMatchesRegularExpression('/<div x-show="kosong.length > 0"\s+x-cloak\s+id="ringkasan-butir-kosong"\s+x-ref="ringkasanKosong"\s+tabindex="-1"\s+aria-labelledby="ringkasan-butir-kosong-judul"/', $html);
        $this->assertStringContainsString("x-text=\"item.kode + ' belum dijawab'\"", $html);
        $this->assertStringContainsString('@click.prevent="fokusButir(item)"', $html);
        $this->assertStringContainsString('@submit="kirim($event)"', $html);
        $this->assertStringContainsString('novalidate', $html);

        // Setiap butir (18 Nielsen + 10 SUS) punya penanda aria-invalid dan teks "Belum dijawab"
        $this->assertSame(18, substr_count($html, ":aria-invalid=\"tandai('nielsen-"));
        $this->assertSame(10, substr_count($html, ":aria-invalid=\"tandai('sus-"));
        $this->assertSame(28, substr_count($html, 'class="text-sm font-medium text-fail">Belum dijawab</p>'));
        $this->assertStringContainsString('id="belum-nielsen-7"', $html);

        // Redaksi butir, nama field, dan kode legenda tidak berubah
        foreach (config('survey.nielsen') as $nomor => $pernyataan) {
            $this->assertStringContainsString('N'.$nomor.'.</span> '.e($pernyataan), $html);
            $this->assertStringContainsString('name="nielsen['.$nomor.']"', $html);
        }
        foreach (config('survey.sus') as $nomor => $pernyataan) {
            $this->assertStringContainsString('SUS'.$nomor.'.</span> '.e($pernyataan), $html);
            $this->assertStringContainsString('name="sus['.$nomor.']"', $html);
        }

        // Validasi server tetap berlaku bila klien dilewati
        $this->post('/survei/'.$portal->survey_token, [
            'persetujuan' => '1',
            'usia_minimal_17' => 'ya',
            'berkepentingan' => 'ya',
        ])->assertSessionHasErrors(['nielsen.1', 'sus.10']);

        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("this.\$nextTick(() => this.\$refs.ringkasanKosong?.focus());", $js);
    }
}
