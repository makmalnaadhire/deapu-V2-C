<?php

namespace Tests\Unit;

use App\Services\IndexCalculator;
use App\Support\NumberFormatter;
use PHPUnit\Framework\TestCase;

class IndexCalculatorTest extends TestCase
{
    private IndexCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new IndexCalculator();
    }

    /**
     * Skenario 2: Rata-rata masalah 18, 42, 6 -> IA = 66,7; 0,0; 100,0.
     * Plus edge case max == min -> 100,0 + peringatan.
     */
    public function test_skenario_2_perhitungan_ia_dan_edge_case_max_sama_dengan_min(): void
    {
        $batch = $this->calculator->calculateIABatch([
            'situs_a' => 18,
            'situs_b' => 42,
            'situs_c' => 6,
        ]);

        $this->assertFalse($batch['is_uniform']);
        $this->assertNull($batch['warning']);
        $this->assertSame(6.0, $batch['min']);
        $this->assertSame(42.0, $batch['max']);

        // Presisi internal penuh (24 / 36 * 100 = 66.66666666666667)
        $this->assertEqualsWithDelta(200.0 / 3.0, $batch['scores']['situs_a'], 1e-12);
        $this->assertSame(0.0, $batch['scores']['situs_b']);
        $this->assertSame(100.0, $batch['scores']['situs_c']);

        // Pembulatan 1 desimal HALF_UP & format koma Bahasa Indonesia
        $this->assertSame(66.7, NumberFormatter::round1($batch['scores']['situs_a']));
        $this->assertSame(0.0, NumberFormatter::round1($batch['scores']['situs_b']));
        $this->assertSame(100.0, NumberFormatter::round1($batch['scores']['situs_c']));

        $this->assertSame('66,7', NumberFormatter::format($batch['scores']['situs_a']));
        $this->assertSame('0,0', NumberFormatter::format($batch['scores']['situs_b']));
        $this->assertSame('100,0', NumberFormatter::format($batch['scores']['situs_c']));

        // Edge case: max == min -> IA = 100.0 dan peringatan tercatat
        $uniformBatch = $this->calculator->calculateIABatch([
            'situs_1' => 12.0,
            'situs_2' => 12.0,
        ]);

        $this->assertTrue($uniformBatch['is_uniform']);
        $this->assertNotNull($uniformBatch['warning']);
        $this->assertSame(100.0, $uniformBatch['scores']['situs_1']);
        $this->assertSame(100.0, $uniformBatch['scores']['situs_2']);
        $this->assertSame('100,0', NumberFormatter::format($uniformBatch['scores']['situs_1']));
    }

    /**
     * Skenario 3: Median seluler 60, komputer 80 -> IP = 70,0.
     */
    public function test_skenario_3_perhitungan_ip_dan_median_lighthouse(): void
    {
        $ip = $this->calculator->calculateIP(60.0, 80.0);

        $this->assertSame(70.0, $ip);
        $this->assertSame(70.0, NumberFormatter::round1($ip));
        $this->assertSame('70,0', NumberFormatter::format($ip));

        // Verifikasi dari kumpulan skor percobaan per halaman (3 percobaan & < 3 percobaan)
        $ipFromRuns = $this->calculator->calculateIPFromPageRuns(
            [[55, 65, 60], [50, 70]], // median: 60 dan 60 -> S_seluler = 60
            [[82, 78, 80], [75, 85]]  // median: 80 dan 80 -> S_komputer = 80
        );

        $this->assertSame(70.0, $ipFromRuns);
    }

    /**
     * Skenario 4: SUS ekstrem (ganjil 5 & genap 1 -> 100,0; sebaliknya -> 0,0).
     */
    public function test_skenario_4_perhitungan_sus_ekstrem(): void
    {
        $maxSus = $this->calculator->calculateSUS([5, 1, 5, 1, 5, 1, 5, 1, 5, 1]);
        $minSus = $this->calculator->calculateSUS([
            1 => 1, 2 => 5, 3 => 1, 4 => 5, 5 => 1,
            6 => 5, 7 => 1, 8 => 5, 9 => 1, 10 => 5,
        ]);

        $this->assertSame(100.0, $maxSus);
        $this->assertSame(0.0, $minSus);
        $this->assertSame('100,0', NumberFormatter::format($maxSus));
        $this->assertSame('0,0', NumberFormatter::format($minSus));
    }

    /**
     * Skenario 5: SUS 62,5 dan rerata Nielsen 3,6 -> IU = 63,8.
     */
    public function test_skenario_5_perhitungan_iu(): void
    {
        $iu = $this->calculator->calculateIU(62.5, 3.6);

        // Presisi internal penuh: (62.5 + ((3.6 - 1) / 4) * 100) / 2 = (62.5 + 65.0) / 2 = 63.75
        $this->assertSame(63.75, $iu);

        // HALF_UP 1 desimal: 63.75 -> 63.8 ('63,8')
        $this->assertSame(63.8, NumberFormatter::round1($iu));
        $this->assertSame('63,8', NumberFormatter::format($iu));
    }

    /**
     * Skenario 6: IA 66.6666667, IP 70.0, IU 63.75, bobot pecahan eksak 1/3 -> IPP = 33,2.
     */
    public function test_skenario_6_perhitungan_ipp_bobot_setara_pecahan_eksak(): void
    {
        $ipp = $this->calculator->calculateIPP(66.6666667, 70.0, 63.75);

        $this->assertEqualsWithDelta(33.19444443333333, $ipp, 1e-12);
        $this->assertSame(33.2, NumberFormatter::round1($ipp));
        $this->assertSame('33,2', NumberFormatter::format($ipp));

        // Pastikan pecahan eksak IA = 200/3 juga menghasilkan 33,2 (bukan 32,9 akibat 0.33)
        $ippExact = $this->calculator->calculateIPP(200.0 / 3.0, 70.0, 63.75);
        $this->assertSame(33.2, NumberFormatter::round1($ippExact));

        $ippWrongTruncatedWeight = $this->calculator->calculateIPP(66.6666667, 70.0, 63.75, 0.33, 0.33, 0.33);
        $this->assertNotSame(NumberFormatter::round1($ipp), NumberFormatter::round1($ippWrongTruncatedWeight));
    }

    /**
     * Skenario 7: IA 66.6666667, IP 70.0 (disurvei = false) -> IPP Teknis = 31,7.
     */
    public function test_skenario_7_perhitungan_ipp_teknis(): void
    {
        $ippTeknis = $this->calculator->calculateIPPTeknis(66.6666667, 70.0);

        $this->assertEqualsWithDelta(31.66666665, $ippTeknis, 1e-12);
        $this->assertSame(31.7, NumberFormatter::round1($ippTeknis));
        $this->assertSame('31,7', NumberFormatter::format($ippTeknis));
    }

    /**
     * Skenario 8: Data skenario 6 dengan bobot 0,2 / 0,6 / 0,2 -> IPP = 31,9.
     */
    public function test_skenario_8_simulasi_bobot_dominan_performa(): void
    {
        $ippSimulasi = $this->calculator->calculateIPP(66.6666667, 70.0, 63.75, 0.2, 0.6, 0.2);

        $this->assertEqualsWithDelta(31.91666666, $ippSimulasi, 1e-12);
        $this->assertSame(31.9, NumberFormatter::round1($ippSimulasi));
        $this->assertSame('31,9', NumberFormatter::format($ippSimulasi));
    }
}
