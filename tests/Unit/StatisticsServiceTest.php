<?php

namespace Tests\Unit;

use App\Services\StatisticsService;
use App\Services\VerificationService;
use PHPUnit\Framework\TestCase;

class StatisticsServiceTest extends TestCase
{
    private StatisticsService $stats;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stats = new StatisticsService();
    }

    /**
     * Verifikasi manual Wilcoxon bertanda:
     * 6 pasangan selisih positif seluruhnya -> W+ = 21, W- = 0, W = 0,
     * Z = (0 - 10.5) / sqrt(22.75) = -2.20139879..., p ≈ 0.0277 < 0.05 (Tolak H0).
     */
    public function test_wilcoxon_signed_rank_cocok_dengan_perhitungan_manual(): void
    {
        $seluler = [50, 55, 60, 62, 65, 70, 80];  // Pasangan ke-7 seri (80 vs 80) -> dikecualikan
        $komputer = [52, 59, 66, 70, 75, 82, 80]; // Selisih: -2, -4, -6, -8, -10, -12, 0

        $result = $this->stats->wilcoxonSignedRank($seluler, $komputer);

        $this->assertFalse($result['insufficient_data']);
        $this->assertSame(7, $result['n_total']);
        $this->assertSame(6, $result['n_efektif']);
        $this->assertSame(0.0, $result['w_plus']);
        $this->assertSame(21.0, $result['w_minus']);
        $this->assertSame(0.0, $result['w_stat']);
        $this->assertEqualsWithDelta(-2.2013987922, $result['z_stat'], 1e-6);
        $this->assertEqualsWithDelta(0.0277078, $result['p_value'], 1e-4);
        $this->assertTrue($result['signifikan']);
    }

    /**
     * Verifikasi manual Kruskal-Wallis 4 wilayah (masing-masing 3 observasi terpisah bersih):
     * Kelompok 1: [10, 11, 12] (rank 1,2,3 -> sum 6)
     * Kelompok 2: [20, 21, 22] (rank 4,5,6 -> sum 15)
     * Kelompok 3: [30, 31, 32] (rank 7,8,9 -> sum 24)
     * Kelompok 4: [40, 41, 42] (rank 10,11,12 -> sum 33)
     * N = 12, H = (12 / (12 * 13)) * ((36 + 225 + 576 + 1089) / 3) - 3 * 13
     *   = (1 / 13) * (1926 / 3) - 39 = (642 / 13) - 39 = 49.38461538 - 39 = 10.38461538, df = 3, p ≈ 0.01556 < 0.05.
     */
    public function test_kruskal_wallis_antar_4_wilayah_cocok_dengan_perhitungan_manual(): void
    {
        $result = $this->stats->kruskalWallis([
            'PPU' => [10, 11, 12],
            'KUKAR' => [20, 21, 22],
            'BPN' => [30, 31, 32],
            'SMD' => [40, 41, 42],
        ]);

        $this->assertFalse($result['insufficient_data']);
        $this->assertSame(12, $result['n']);
        $this->assertSame(4, $result['k_kelompok']);
        $this->assertSame(3, $result['df']);
        $this->assertEqualsWithDelta(10.3846153846, $result['h_stat'], 1e-6);
        $this->assertEqualsWithDelta(0.015564, $result['p_value'], 1e-4);
        $this->assertTrue($result['signifikan']);
    }

    /**
     * Verifikasi manual Kendall's W (3 alat pada 4 situs):
     * - Kesepakatan sempurna -> W = 1.0, chi_square = 3 * 3 * 1.0 = 9.0, df = 3, p ≈ 0.02929.
     * - Peringkat saling meniadakan -> W = 0.0.
     */
    public function test_kendall_w_antar_3_alat_cocok_dengan_perhitungan_manual(): void
    {
        $perfect = $this->stats->kendallW([
            [5, 12, 20, 35], // axe: rank 1, 2, 3, 4
            [3, 8, 15, 28],  // wave: rank 1, 2, 3, 4
            [7, 14, 22, 40], // equal_access: rank 1, 2, 3, 4
        ]);

        $this->assertFalse($perfect['insufficient_data']);
        $this->assertSame(3, $perfect['m_penilai']);
        $this->assertSame(4, $perfect['n_objek']);
        $this->assertSame(3, $perfect['df']);
        $this->assertEqualsWithDelta(1.0, $perfect['w_stat'], 1e-12);
        $this->assertEqualsWithDelta(9.0, $perfect['chi_square'], 1e-12);
        $this->assertEqualsWithDelta(0.0292909, $perfect['p_value'], 1e-4);
        $this->assertTrue($perfect['signifikan']);

        // Kasus saling berlawanan pada 3 objek (Latin square): jumlah rank tiap objek sama persis = 6 -> S = 0 -> W = 0
        $zeroAgreement = $this->stats->kendallW([
            [1, 2, 3],
            [2, 3, 1],
            [3, 1, 2],
        ]);
        $this->assertEqualsWithDelta(0.0, $zeroAgreement['w_stat'], 1e-12);
    }

    /**
     * Verifikasi manual Spearman rho + peringatan eksplisit bila n kecil (n = 5 < 10):
     * x = [10, 20, 30, 40, 50] (rank 1,2,3,4,5)
     * y = [15, 25, 20, 45, 55] (rank 1,3,2,4,5) -> sum(d^2) = 0 + 1 + 1 + 0 + 0 = 2
     * rho = 1 - (6 * 2) / (5 * 24) = 1 - 12/120 = 0.9
     * t = 0.9 * sqrt(3 / (1 - 0.81)) = 0.9 * sqrt(3 / 0.19) = 3.576237..., df = 3.
     * n < 10 -> p eksak: 10 dari 5! = 120 permutasi punya |rho| >= 0.9, sehingga p = 10/120 = 0.083333.
     * (Pendekatan t memberi 0.037386, terlalu kecil untuk n = 5.)
     */
    public function test_spearman_correlation_dan_peringatan_sampel_kecil_cocok_manual(): void
    {
        $result = $this->stats->spearmanCorrelation(
            [10, 20, 30, 40, 50],
            [15, 25, 20, 45, 55]
        );

        $this->assertFalse($result['insufficient_data']);
        $this->assertSame(5, $result['n']);
        $this->assertNotNull($result['peringatan_sampel_kecil']);
        $this->assertEqualsWithDelta(0.9, $result['rho'], 1e-12);
        $this->assertEqualsWithDelta(3.576237364, $result['t_stat'], 1e-6);
        $this->assertEqualsWithDelta(10 / 120, $result['p_value'], 1e-12);
        $this->assertSame('eksak', $result['metode_p']);
        $this->assertFalse($result['signifikan']);
        $this->assertStringStartsWith('Gagal Tolak H0', $result['keputusan']);
    }

    public function test_spearman_n_4_tidak_mungkin_signifikan_walau_rho_sempurna(): void
    {
        $sempurna = $this->stats->spearmanCorrelation([1, 2, 3, 4], [10, 20, 30, 40]);
        $this->assertEqualsWithDelta(1.0, $sempurna['rho'], 1e-12);
        $this->assertEqualsWithDelta(2 / 24, $sempurna['p_value'], 1e-12);
        $this->assertEqualsWithDelta(2 / 24, $sempurna['p_minimum'], 1e-12);
        $this->assertFalse($sempurna['signifikan']);
        $this->assertSame(
            'Tidak dapat disimpulkan (dengan n = 4, uji ini tidak mungkin mencapai signifikansi pada α = 0,05).',
            $sempurna['keputusan']
        );

        // rho = 0,8 dan rho = -0,8 -> 8 dari 24 permutasi
        foreach ([[1, 2, 4, 3], [4, 3, 1, 2]] as $y) {
            $this->assertEqualsWithDelta(8 / 24, $this->stats->spearmanCorrelation([1, 2, 3, 4], $y)['p_value'], 1e-12);
        }
    }

    public function test_spearman_eksak_n_5_seri_dan_n_9_serta_pendekatan_t_untuk_n_10(): void
    {
        $lima = $this->stats->spearmanCorrelation([1, 2, 3, 4, 5], [1, 2, 3, 4, 5]);
        $this->assertEqualsWithDelta(2 / 120, $lima['p_value'], 1e-12);
        $this->assertTrue($lima['signifikan']);

        // Nilai seri: y = [1,1,2,3] -> permutasi dihitung atas peringkat 1,5; 1,5; 3; 4
        $seri = $this->stats->spearmanCorrelation([1, 2, 3, 4], [1, 1, 2, 3]);
        $this->assertEqualsWithDelta(4 / 24, $seri['p_value'], 1e-12);

        $sembilan = $this->stats->spearmanCorrelation(range(1, 9), range(1, 9));
        $this->assertEqualsWithDelta(2 / 362880, $sembilan['p_value'], 1e-15);

        // n = 10: tukar satu pasang bersebelahan -> rho = 1 - 12/990, memakai pendekatan t
        $sepuluh = $this->stats->spearmanCorrelation(range(1, 10), [2, 1, 3, 4, 5, 6, 7, 8, 9, 10]);
        $this->assertSame('aproksimasi_t', $sepuluh['metode_p']);
        $this->assertNull($sepuluh['p_minimum']);
        $this->assertNull($sepuluh['peringatan_sampel_kecil']);
        $this->assertTrue($sepuluh['signifikan']);
    }

    /**
     * Verifikasi manual Alfa Cronbach dan Korelasi Butir-Total Terkoreksi pada 5 responden x 4 butir:
     * Responden 1: [2, 2, 2, 2] -> Total = 8
     * Responden 2: [3, 3, 3, 2] -> Total = 11
     * Responden 3: [3, 4, 3, 3] -> Total = 13
     * Responden 4: [4, 4, 4, 4] -> Total = 16
     * Responden 5: [5, 5, 5, 4] -> Total = 19
     * Varians tiap butir:
     * - B1 [2,3,3,4,5]: mean 3.4, ss = 5.2, var = 1.3
     * - B2 [2,3,4,4,5]: mean 3.6, ss = 5.2, var = 1.3
     * - B3 [2,3,3,4,5]: mean 3.4, ss = 5.2, var = 1.3
     * - B4 [2,2,3,4,4]: mean 3.0, ss = 4.0, var = 1.0
     * sum(var_butir) = 4.9
     * Total [8,11,13,16,19]: mean = 13.4, ss = 73.2, var_total = 18.3
     * alpha = (4 / 3) * (1 - 4.9 / 18.3) = 1.33333333 * (13.4 / 18.3) = 53.6 / 54.9 = 0.97632058... >= 0.70 (Reliabel!).
     */
    public function test_alfa_cronbach_dan_korelasi_butir_total_cocok_manual(): void
    {
        $matrix = [
            [2, 2, 2, 2],
            [3, 3, 3, 2],
            [3, 4, 3, 3],
            [4, 4, 4, 4],
            [5, 5, 5, 4],
        ];

        $result = $this->stats->reliabilityAndItemTotal($matrix);

        $this->assertFalse($result['insufficient_data']);
        $this->assertSame(5, $result['n_responden']);
        $this->assertSame(4, $result['k_butir']);
        $this->assertEqualsWithDelta(53.6 / 54.9, $result['cronbach_alpha'], 1e-8);
        $this->assertTrue($result['reliabel']);
        $this->assertCount(4, $result['item_total']);

        foreach ($result['item_total'] as $item) {
            $this->assertGreaterThan(0.85, $item['r_butir_total_terkoreksi']);
        }
    }

    /**
     * Verifikasi sampling deterministik Mt19937 pada VerificationService:
     * max(1, ceil(n * 0.10)) dan seed identik menghasilkan daftar ID identik.
     */
    public function test_verification_service_sampling_deterministik_berbasis_seed(): void
    {
        $service = new VerificationService();

        $this->assertSame(0, $service->calculateSampleSize(0));
        $this->assertSame(1, $service->calculateSampleSize(1));
        $this->assertSame(1, $service->calculateSampleSize(9));
        $this->assertSame(1, $service->calculateSampleSize(10));
        $this->assertSame(2, $service->calculateSampleSize(11));
        $this->assertSame(3, $service->calculateSampleSize(25));

        $population = range(1, 25);
        $sampleA = $service->sampleIdsDeterministically($population, 20261215);
        $sampleB = $service->sampleIdsDeterministically($population, 20261215);
        $sampleDifferentSeed = $service->sampleIdsDeterministically($population, 99999999);

        $this->assertCount(3, $sampleA);
        $this->assertSame($sampleA, $sampleB);
        $this->assertNotSame($sampleA, $sampleDifferentSeed);
    }
}
