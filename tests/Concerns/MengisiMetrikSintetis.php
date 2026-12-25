<?php

namespace Tests\Concerns;

use App\Models\LighthouseRun;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Models\UniqueIssue;
use App\Models\Website;

/**
 * Mengisi data metrik sintetis khusus tes. DatabaseSeeder sengaja tidak memuat angka penilaian,
 * sedangkan situs tanpa data lengkap tidak diperingkat.
 */
trait MengisiMetrikSintetis
{
    protected function isiMetrikSemuaSitusAktif(): void
    {
        foreach (Website::where('status', 'aktif')->with('pages')->orderBy('id')->get()->values() as $i => $situs) {
            $this->isiTemuan($situs, 2 + $i);
            $this->isiLighthouse($situs, 40 + ($i * 3), 60 + ($i * 2));
            if ($situs->disurvei) {
                $this->isiSurvei($situs, 3 + ($i % 2));
            }
        }
    }

    protected function isiTemuan(Website $situs, int $jumlahPerHalaman): void
    {
        foreach ($situs->pages as $halaman) {
            for ($i = 1; $i <= $jumlahPerHalaman; $i++) {
                UniqueIssue::create([
                    'page_id' => $halaman->id,
                    'kriteria_wcag' => '1.1.1',
                    'selector_norm' => "img.item-{$i}",
                    'terdeteksi_axe' => true,
                    'terdeteksi_wave' => $i % 2 === 0,
                    'terdeteksi_equal_access' => false,
                ]);
            }
        }
    }

    protected function isiLighthouse(Website $situs, ?float $seluler, ?float $komputer): void
    {
        foreach ($situs->pages as $halaman) {
            foreach (['seluler' => $seluler, 'komputer' => $komputer] as $perangkat => $skor) {
                for ($percobaan = 1; $skor !== null && $percobaan <= 3; $percobaan++) {
                    LighthouseRun::create([
                        'page_id' => $halaman->id,
                        'perangkat' => $perangkat,
                        'percobaan' => $percobaan,
                        'skor' => $skor,
                        'fcp_s' => 2.0,
                        'lcp_s' => 3.0,
                        'tbt_ms' => 150.0,
                        'cls' => 0.05,
                        'versi' => '12.2.0',
                        'tanggal_uji' => '2026-12-01',
                    ]);
                }
            }
        }
    }

    protected function isiSurvei(Website $situs, int $nilai): void
    {
        $respons = SurveyResponse::create([
            'website_id' => $situs->id,
            'sumber' => 'impor',
            'perangkat' => 'seluler',
            'tugas1' => true,
            'tugas2' => true,
            'tugas3' => true,
            'is_valid' => true,
        ]);

        foreach (['nielsen' => 18, 'sus' => 10] as $instrumen => $jumlahButir) {
            for ($butir = 1; $butir <= $jumlahButir; $butir++) {
                SurveyAnswer::create([
                    'survey_response_id' => $respons->id,
                    'instrumen' => $instrumen,
                    'nomor_butir' => $butir,
                    'nilai' => $nilai,
                ]);
            }
        }
    }
}
