<?php

namespace Tests\Unit;

use App\Services\IndexCalculator;
use App\Services\PriorityService;
use App\Support\NumberFormatter;
use PHPUnit\Framework\TestCase;

class PriorityServiceTest extends TestCase
{
    private PriorityService $priorityService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->priorityService = new PriorityService(new IndexCalculator());
    }

    public function test_klasifikasi_tertil_sesuai_aturan_ceil_n_per_3(): void
    {
        // n = 3 -> [1, 2, 3]
        $this->assertSame([1, 2, 3], [
            $this->priorityService->determineTier(1, 3),
            $this->priorityService->determineTier(2, 3),
            $this->priorityService->determineTier(3, 3),
        ]);

        // n = 4 (mis. 4 Portal Utama) -> ceil(4/3) = 2 di Tingkatan 1, lalu 1 di Tingkatan 2, 1 di Tingkatan 3
        $this->assertSame([1, 1, 2, 3], [
            $this->priorityService->determineTier(1, 4),
            $this->priorityService->determineTier(2, 4),
            $this->priorityService->determineTier(3, 4),
            $this->priorityService->determineTier(4, 4),
        ]);

        // n = 8 (mis. 8 Situs Perangkat Daerah) -> ceil(8/3) = 3 di T1, 3 di T2, 2 di T3
        $tiersFor8 = [];
        for ($r = 1; $r <= 8; $r++) {
            $tiersFor8[] = $this->priorityService->determineTier($r, 8);
        }
        $this->assertSame([1, 1, 1, 2, 2, 2, 3, 3], $tiersFor8);
    }

    public function test_pemisahan_peringkat_ipp_penuh_vs_ipp_teknis_dan_pengecualian_situs_gagal_dimuat(): void
    {
        $result = $this->priorityService->evaluateAndRank([
            // Kelompok A: Portal Utama (disurvei = true)
            [
                'website_id' => 1,
                'url' => 'https://penajamkab.go.id',
                'status' => 'aktif',
                'disurvei' => true,
                'nilai_akses_mentah' => 18.0, // IA = 66.6666667
                'ip' => 70.0,
                'iu' => 63.75,                // IPP Penuh setara = 33.1944... -> 33,2
            ],
            [
                'website_id' => 2,
                'url' => 'https://kukarkab.go.id',
                'status' => 'aktif',
                'disurvei' => true,
                'nilai_akses_mentah' => 42.0, // IA = 0.0
                'ip' => 50.0,
                'iu' => 60.0,                 // IPP Penuh lebih tinggi (lebih mendesak)
            ],
            // Kelompok B: Perangkat Daerah (disurvei = false)
            [
                'website_id' => 3,
                'url' => 'https://disdukcapil.penajamkab.go.id',
                'status' => 'aktif',
                'disurvei' => false,
                'nilai_akses_mentah' => 18.0, // IA = 66.6666667
                'ip' => 70.0,                 // Skenario 7: IPP Teknis = 31.6666... -> 31,7
            ],
            [
                'website_id' => 4,
                'url' => 'https://dinkes.penajamkab.go.id',
                'status' => 'aktif',
                'disurvei' => false,
                'nilai_akses_mentah' => 6.0,  // IA = 100.0
                'ip' => 90.0,                 // IPP Teknis = 5.0 -> 5,0
            ],
            // Situs gagal_dimuat: memiliki nilai ekstrem namun WAJIB dikecualikan dari min-max & peringkat
            [
                'website_id' => 99,
                'url' => 'https://dishub.kukarkab.go.id',
                'status' => 'gagal_dimuat',
                'disurvei' => false,
                'nilai_akses_mentah' => 999.0,
                'ip' => 0.0,
            ],
        ]);

        // Min-max dihitung hanya dari situs aktif (6.0 s.d. 42.0), bukan 999.0
        $this->assertSame(6.0, $result['min_x']);
        $this->assertSame(42.0, $result['max_x']);
        $this->assertCount(1, $result['excluded']);
        $this->assertSame(99, $result['excluded'][0]['website_id']);

        // Kelompok A (IPP Penuh): 2 situs, peringkat 1 & 2 terpisah dari Kelompok B
        $this->assertCount(2, $result['penuh']);
        $this->assertSame(2, $result['penuh'][0]['website_id']);
        $this->assertSame(1, $result['penuh'][0]['peringkat']);
        $this->assertSame('penuh', $result['penuh'][0]['jenis_ipp']);

        $this->assertSame(1, $result['penuh'][1]['website_id']);
        $this->assertSame(2, $result['penuh'][1]['peringkat']);
        $this->assertSame('33,2', NumberFormatter::format($result['penuh'][1]['ipp']));

        // Kelompok B (IPP Teknis): 2 situs, peringkat dimulai ulang dari 1
        $this->assertCount(2, $result['teknis']);
        $this->assertSame(3, $result['teknis'][0]['website_id']);
        $this->assertSame(1, $result['teknis'][0]['peringkat']);
        $this->assertSame('teknis', $result['teknis'][0]['jenis_ipp']);
        $this->assertNull($result['teknis'][0]['iu']);
        $this->assertSame('31,7', NumberFormatter::format($result['teknis'][0]['ipp']));

        $this->assertSame(4, $result['teknis'][1]['website_id']);
        $this->assertSame(2, $result['teknis'][1]['peringkat']);
        $this->assertSame('5,0', NumberFormatter::format($result['teknis'][1]['ipp']));
    }
}
