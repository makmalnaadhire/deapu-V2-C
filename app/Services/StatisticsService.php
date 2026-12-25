<?php

namespace App\Services;

use InvalidArgumentException;
use MathPHP\Probability\Distribution\Continuous\ChiSquared;
use MathPHP\Probability\Distribution\Continuous\StandardNormal;
use MathPHP\Probability\Distribution\Continuous\StudentT;

class StatisticsService
{
    public const DEFAULT_ALPHA = 0.05;

    public const SMALL_SAMPLE_THRESHOLD = 10;

    private const EPSILON = 1e-12;

    /**
     * Peringkat rata-rata (fractional ranking) untuk menangani nilai kembar (ties).
     *
     * @param  list<int|float>  $values
     * @return array{ranks: list<float>, tie_sum: float}
     */
    public function rankWithTies(array $values): array
    {
        $n = count($values);
        if ($n === 0) {
            return ['ranks' => [], 'tie_sum' => 0.0];
        }

        $indexed = [];
        foreach (array_values($values) as $idx => $val) {
            $indexed[] = ['index' => $idx, 'value' => (float) $val];
        }

        usort($indexed, static fn (array $a, array $b): int => $a['value'] <=> $b['value']);

        $ranks = array_fill(0, $n, 0.0);
        $tieSum = 0.0;
        $i = 0;

        while ($i < $n) {
            $j = $i;
            while ($j + 1 < $n && abs($indexed[$j + 1]['value'] - $indexed[$i]['value']) < self::EPSILON) {
                $j++;
            }

            $avgRank = (($i + 1) + ($j + 1)) / 2.0;
            $tieCount = ($j - $i) + 1;

            if ($tieCount > 1) {
                $tieSum += ($tieCount ** 3) - $tieCount;
            }

            for ($k = $i; $k <= $j; $k++) {
                $ranks[$indexed[$k]['index']] = $avgRank;
            }

            $i = $j + 1;
        }

        return [
            'ranks' => $ranks,
            'tie_sum' => (float) $tieSum,
        ];
    }

    /**
     * Uji Peringkat Bertanda Wilcoxon (Wilcoxon Signed-Rank Test) dua sampel berpasangan (mis. Seluler vs Komputer).
     * Menggunakan koreksi angka kembar standar SPSS (Asymp. Sig. 2-tailed).
     *
     * @param  list<int|float>  $sampleA
     * @param  list<int|float>  $sampleB
     * @return array<string, mixed>
     */
    public function wilcoxonSignedRank(array $sampleA, array $sampleB, float $alpha = self::DEFAULT_ALPHA): array
    {
        if (count($sampleA) !== count($sampleB)) {
            throw new InvalidArgumentException('Kedua sampel berpasangan Wilcoxon harus memiliki ukuran yang sama.');
        }

        $a = array_values($sampleA);
        $b = array_values($sampleB);
        $nTotal = count($a);

        $absDiffs = [];
        $signs = [];

        for ($i = 0; $i < $nTotal; $i++) {
            $diff = (float) $a[$i] - (float) $b[$i];
            if (abs($diff) < self::EPSILON) {
                continue; // Selisih nol dikecualikan sesuai konvensi Wilcoxon/SPSS
            }
            $absDiffs[] = abs($diff);
            $signs[] = $diff > 0 ? 1 : -1;
        }

        $nEffective = count($absDiffs);

        if ($nEffective < 1) {
            return [
                'insufficient_data' => true,
                'n_total' => $nTotal,
                'n_efektif' => 0,
                'w_plus' => 0.0,
                'w_minus' => 0.0,
                'w_stat' => null,
                'z_stat' => null,
                'p_value' => null,
                'alpha' => $alpha,
                'signifikan' => false,
                'keputusan' => 'Data tidak mencukupi (seluruh selisih pasangan bernilai nol atau belum ada pasangan).',
            ];
        }

        $ranked = $this->rankWithTies($absDiffs);
        $wPlus = 0.0;
        $wMinus = 0.0;

        foreach ($ranked['ranks'] as $idx => $rank) {
            if ($signs[$idx] > 0) {
                $wPlus += $rank;
            } else {
                $wMinus += $rank;
            }
        }

        $wStat = min($wPlus, $wMinus);
        $mean = ($nEffective * ($nEffective + 1)) / 4.0;
        $variance = (($nEffective * ($nEffective + 1) * ((2 * $nEffective) + 1)) / 24.0) - ($ranked['tie_sum'] / 48.0);

        if ($variance <= self::EPSILON) {
            $zStat = 0.0;
            $pValue = 1.0;
        } else {
            $zStat = ($wStat - $mean) / sqrt($variance);
            $normal = new StandardNormal();
            $pValue = min(1.0, max(0.0, 2.0 * $normal->cdf(-abs($zStat))));
        }

        $signifikan = $pValue < $alpha;

        return [
            'insufficient_data' => false,
            'n_total' => $nTotal,
            'n_efektif' => $nEffective,
            'w_plus' => $wPlus,
            'w_minus' => $wMinus,
            'w_stat' => $wStat,
            'z_stat' => $zStat,
            'p_value' => $pValue,
            'alpha' => $alpha,
            'signifikan' => $signifikan,
            'keputusan' => $signifikan
                ? 'Tolak H0 (Terdapat perbedaan signifikan antara performa seluler dan komputer pada α = 0,05).'
                : 'Gagal Tolak H0 (Tidak terdapat perbedaan signifikan antara performa seluler dan komputer pada α = 0,05).',
        ];
    }

    /**
     * Uji Kruskal-Wallis H untuk k kelompok independen (mis. perbandingan antar 4 wilayah penyangga IKN).
     *
     * @param  array<string, list<int|float>>  $groups
     * @return array<string, mixed>
     */
    public function kruskalWallis(array $groups, float $alpha = self::DEFAULT_ALPHA): array
    {
        $nonEmptyGroups = [];
        $pooled = [];
        $groupRanges = [];

        foreach ($groups as $name => $values) {
            if ($values === []) {
                continue;
            }
            $cleanValues = array_map(static fn ($v): float => (float) $v, array_values($values));
            $startIndex = count($pooled);
            foreach ($cleanValues as $v) {
                $pooled[] = $v;
            }
            $nonEmptyGroups[$name] = $cleanValues;
            $groupRanges[$name] = [
                'start' => $startIndex,
                'count' => count($cleanValues),
            ];
        }

        $k = count($nonEmptyGroups);
        $nTotal = count($pooled);

        if ($k < 2 || $nTotal <= $k) {
            return [
                'insufficient_data' => true,
                'n' => $nTotal,
                'k_kelompok' => $k,
                'df' => max(0, $k - 1),
                'h_stat' => null,
                'p_value' => null,
                'alpha' => $alpha,
                'signifikan' => false,
                'keputusan' => 'Data tidak mencukupi (minimal membutuhkan 2 kelompok terisi dengan variasi observasi).',
            ];
        }

        $ranked = $this->rankWithTies($pooled);
        $ranks = $ranked['ranks'];

        $sumRankSqOverN = 0.0;
        $meanRanksByGroup = [];

        foreach ($groupRanges as $name => $meta) {
            $groupRankSum = 0.0;
            for ($idx = $meta['start']; $idx < $meta['start'] + $meta['count']; $idx++) {
                $groupRankSum += $ranks[$idx];
            }
            $sumRankSqOverN += ($groupRankSum ** 2) / $meta['count'];
            $meanRanksByGroup[$name] = $groupRankSum / $meta['count'];
        }

        $hRaw = ((12.0 / ($nTotal * ($nTotal + 1.0))) * $sumRankSqOverN) - (3.0 * ($nTotal + 1.0));
        $tieCorrection = 1.0 - ($ranked['tie_sum'] / (($nTotal ** 3) - $nTotal));

        $hStat = $tieCorrection > self::EPSILON ? max(0.0, $hRaw / $tieCorrection) : 0.0;
        $df = $k - 1;
        $chiSq = new ChiSquared((float) $df);
        $pValue = min(1.0, max(0.0, 1.0 - $chiSq->cdf($hStat)));
        $signifikan = $pValue < $alpha;

        return [
            'insufficient_data' => false,
            'n' => $nTotal,
            'k_kelompok' => $k,
            'df' => $df,
            'h_stat' => $hStat,
            'p_value' => $pValue,
            'mean_ranks' => $meanRanksByGroup,
            'alpha' => $alpha,
            'signifikan' => $signifikan,
            'keputusan' => $signifikan
                ? 'Tolak H0 (Terdapat perbedaan signifikan sekurangnya antar dua wilayah pada α = 0,05).'
                : 'Gagal Tolak H0 (Tidak terdapat perbedaan signifikan antar wilayah pada α = 0,05).',
        ];
    }

    /**
     * Koefisien Konkordansi Kendall's W untuk mengukur keselarasan peringkat antar m penilai/alat pada n objek.
     *
     * @param  list<list<int|float>>  $ratingsMatrix  Matriks m baris (alat) x n kolom (situs/halaman)
     * @return array<string, mixed>
     */
    public function kendallW(array $ratingsMatrix, float $alpha = self::DEFAULT_ALPHA): array
    {
        $m = count($ratingsMatrix);
        if ($m < 2) {
            return [
                'insufficient_data' => true,
                'm_penilai' => $m,
                'n_objek' => 0,
                'df' => 0,
                'w_stat' => null,
                'chi_square' => null,
                'p_value' => null,
                'alpha' => $alpha,
                'signifikan' => false,
                'keputusan' => 'Data tidak mencukupi (minimal membutuhkan 2 alat dan 2 objek penilaian).',
            ];
        }

        $rows = array_values($ratingsMatrix);
        $n = count($rows[0]);

        foreach ($rows as $row) {
            if (count($row) !== $n) {
                throw new InvalidArgumentException('Setiap baris alat pada matriks Kendall W harus memiliki jumlah objek yang sama.');
            }
        }

        if ($n < 2) {
            return [
                'insufficient_data' => true,
                'm_penilai' => $m,
                'n_objek' => $n,
                'df' => 0,
                'w_stat' => null,
                'chi_square' => null,
                'p_value' => null,
                'alpha' => $alpha,
                'signifikan' => false,
                'keputusan' => 'Data tidak mencukupi (minimal membutuhkan 2 situs aktif untuk dibandingkan).',
            ];
        }

        $rankSums = array_fill(0, $n, 0.0);
        $totalTieAdjustment = 0.0;

        foreach ($rows as $row) {
            $ranked = $this->rankWithTies(array_values($row));
            $totalTieAdjustment += $ranked['tie_sum'];
            foreach ($ranked['ranks'] as $objIdx => $r) {
                $rankSums[$objIdx] += $r;
            }
        }

        $meanRankSum = 0.5 * $m * ($n + 1.0);
        $s = 0.0;
        foreach ($rankSums as $rSum) {
            $s += ($rSum - $meanRankSum) ** 2;
        }

        $denominator = (($m ** 2) * (($n ** 3) - $n)) - ($m * $totalTieAdjustment);
        $w = $denominator > self::EPSILON ? min(1.0, max(0.0, (12.0 * $s) / $denominator)) : 0.0;

        $df = $n - 1;
        $chiSquareStat = $m * ($n - 1.0) * $w;
        $chiDist = new ChiSquared((float) $df);
        $pValue = min(1.0, max(0.0, 1.0 - $chiDist->cdf($chiSquareStat)));
        $signifikan = $pValue < $alpha;

        return [
            'insufficient_data' => false,
            'm_penilai' => $m,
            'n_objek' => $n,
            'df' => $df,
            'w_stat' => $w,
            'chi_square' => $chiSquareStat,
            'p_value' => $pValue,
            'alpha' => $alpha,
            'signifikan' => $signifikan,
            'keputusan' => $signifikan
                ? 'Tolak H0 (Terdapat keselarasan peringkat yang signifikan antar 3 alat audit pada α = 0,05).'
                : 'Gagal Tolak H0 (Keselarasan peringkat antar 3 alat audit belum signifikan pada α = 0,05).',
        ];
    }

    /**
     * Korelasi Peringkat Spearman (rho) antara dua variabel (mis. Indeks Teknis vs Indeks Usability),
     * dilengkapi peringatan eksplisit bila ukuran sampel n kecil (< 10).
     *
     * @param  list<int|float>  $x
     * @param  list<int|float>  $y
     * @return array<string, mixed>
     */
    public function spearmanCorrelation(array $x, array $y, float $alpha = self::DEFAULT_ALPHA): array
    {
        if (count($x) !== count($y)) {
            throw new InvalidArgumentException('Kedua variabel pada korelasi Spearman harus memiliki panjang yang sama.');
        }

        $n = count($x);
        $smallSampleWarning = $n < self::SMALL_SAMPLE_THRESHOLD
            ? "Peringatan ukuran sampel kecil (n = {$n} < ".self::SMALL_SAMPLE_THRESHOLD.'): nilai p-value bersifat indikatif/eksploratif karena terbatasnya jumlah Portal Utama yang disurvei.'
            : null;

        if ($n < 3) {
            return [
                'insufficient_data' => true,
                'n' => $n,
                'rho' => null,
                't_stat' => null,
                'p_value' => null,
                'p_minimum' => null,
                'metode_p' => null,
                'alpha' => $alpha,
                'signifikan' => false,
                'peringatan_sampel_kecil' => $smallSampleWarning,
                'keputusan' => 'Data tidak mencukupi (korelasi Spearman membutuhkan minimal n = 3 pasangan observasi).',
            ];
        }

        $rx = $this->rankWithTies(array_values($x))['ranks'];
        $ry = $this->rankWithTies(array_values($y))['ranks'];

        $rho = $this->pearsonCorrelation($rx, $ry);

        if ($rho === null) {
            return [
                'insufficient_data' => true,
                'n' => $n,
                'rho' => null,
                't_stat' => null,
                'p_value' => null,
                'p_minimum' => null,
                'metode_p' => null,
                'alpha' => $alpha,
                'signifikan' => false,
                'peringatan_sampel_kecil' => $smallSampleWarning,
                'keputusan' => 'Salah satu variabel memiliki varians nol (konstan), sehingga koefisien korelasi tidak terdefinisi.',
            ];
        }

        $df = $n - 2;
        $tStat = abs($rho) >= 1.0 - self::EPSILON
            ? null
            : $rho * sqrt($df / (1.0 - ($rho ** 2)));

        $pMinimum = null;
        if ($n < self::SMALL_SAMPLE_THRESHOLD) {
            // Pendekatan t tidak sahih untuk n kecil (mis. n = 4 & rho = 1 memberi p = 0), jadi p dihitung eksak.
            ['p_value' => $pValue, 'p_minimum' => $pMinimum] = $this->exactSpearmanPValue($rx, $ry);
        } elseif ($tStat === null) {
            $pValue = 0.0;
        } else {
            $studentT = new StudentT((float) $df);
            $pValue = min(1.0, max(0.0, 2.0 * (1.0 - $studentT->cdf(abs($tStat)))));
        }

        $signifikan = $pValue < $alpha;

        if ($pMinimum !== null && $pMinimum >= $alpha) {
            $keputusan = "Tidak dapat disimpulkan (dengan n = {$n}, uji ini tidak mungkin mencapai signifikansi pada α = 0,05).";
        } elseif ($signifikan) {
            $keputusan = 'Tolak H0 (Terdapat hubungan monotonik signifikan pada α = 0,05).';
        } else {
            $keputusan = 'Gagal Tolak H0 (Tidak terdapat hubungan monotonik signifikan pada α = 0,05).';
        }

        return [
            'insufficient_data' => false,
            'n' => $n,
            'df' => $df,
            'rho' => $rho,
            't_stat' => $tStat,
            'p_value' => $pValue,
            'p_minimum' => $pMinimum,
            'metode_p' => $pMinimum !== null ? 'eksak' : 'aproksimasi_t',
            'alpha' => $alpha,
            'signifikan' => $signifikan,
            'peringatan_sampel_kecil' => $smallSampleWarning,
            'keputusan' => $keputusan,
        ];
    }

    /**
     * P-value eksak dua sisi Spearman lewat seluruh n! permutasi peringkat Y (algoritma Heap):
     * proporsi permutasi dengan |rho| >= |rho teramati|. Berlaku juga saat ada nilai seri.
     *
     * Rata-rata dan simpangan peringkat tidak berubah oleh permutasi, sehingga membandingkan |rho|
     * setara dengan membandingkan |sum(rx * ry) - n * rerata_x * rerata_y|. Jumlah itu diperbarui
     * per pertukaran, tanpa menyimpan daftar permutasi.
     *
     * @param  list<float>  $rx
     * @param  list<float>  $ry
     * @return array{p_value: float, p_minimum: float} p_minimum = p terkecil yang mungkin dicapai data ini
     */
    private function exactSpearmanPValue(array $rx, array $ry): array
    {
        $tolerance = 1e-9;
        $n = count($rx);
        $center = array_sum($rx) * array_sum($ry) / $n;

        $sum = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $sum += $rx[$i] * $ry[$i];
        }

        $observed = abs($sum - $center);
        $total = 1;
        $asExtreme = 1;
        $maxDeviation = $observed;
        $maxCount = 1;

        $counters = array_fill(0, $n, 0);
        $i = 1;
        while ($i < $n) {
            if ($counters[$i] >= $i) {
                $counters[$i] = 0;
                $i++;

                continue;
            }

            $j = $i % 2 === 0 ? 0 : $counters[$i];
            $sum += ($rx[$i] - $rx[$j]) * ($ry[$j] - $ry[$i]);
            [$ry[$i], $ry[$j]] = [$ry[$j], $ry[$i]];

            $deviation = abs($sum - $center);
            $total++;
            if ($deviation >= $observed - $tolerance) {
                $asExtreme++;
            }
            if ($deviation > $maxDeviation + $tolerance) {
                $maxDeviation = $deviation;
                $maxCount = 1;
            } elseif ($deviation >= $maxDeviation - $tolerance) {
                $maxCount++;
            }

            $counters[$i]++;
            $i = 1;
        }

        return [
            'p_value' => $asExtreme / $total,
            'p_minimum' => $maxCount / $total,
        ];
    }

    /**
     * Uji Reliabilitas Alfa Cronbach (ambang reliabel >= 0,70) dan Korelasi Butir-Total Terkoreksi (Corrected Item-Total).
     *
     * @param  list<list<int|float>>  $respondentMatrix  Matriks N responden x K butir (skala searah)
     * @return array{
     *     insufficient_data: bool,
     *     n_responden: int,
     *     k_butir: int,
     *     cronbach_alpha: ?float,
     *     reliabel: bool,
     *     ambang_alpha: float,
     *     keputusan: string,
     *     item_total: list<array{nomor_butir: int, mean: float, sd: float, r_butir_total_terkoreksi: ?float, r_butir_total: ?float}>
     * }
     */
    public function reliabilityAndItemTotal(array $respondentMatrix, float $threshold = 0.70): array
    {
        $n = count($respondentMatrix);
        $k = $n > 0 ? count($respondentMatrix[0]) : 0;

        if ($n < 2 || $k < 2) {
            return [
                'insufficient_data' => true,
                'n_responden' => $n,
                'k_butir' => $k,
                'cronbach_alpha' => null,
                'reliabel' => false,
                'ambang_alpha' => $threshold,
                'keputusan' => 'Data tidak mencukupi (membutuhkan minimal 2 responden valid dan 2 butir kuesioner).',
                'item_total' => [],
            ];
        }

        $matrix = [];
        $totals = array_fill(0, $n, 0.0);

        foreach (array_values($respondentMatrix) as $rIdx => $row) {
            if (count($row) !== $k) {
                throw new InvalidArgumentException('Seluruh responden harus memiliki jumlah butir yang sama.');
            }
            $cleanRow = array_map(static fn ($v): float => (float) $v, array_values($row));
            $matrix[$rIdx] = $cleanRow;
            $totals[$rIdx] = array_sum($cleanRow);
        }

        $totalVariance = $this->sampleVariance($totals);
        if ($totalVariance <= self::EPSILON) {
            return [
                'insufficient_data' => true,
                'n_responden' => $n,
                'k_butir' => $k,
                'cronbach_alpha' => null,
                'reliabel' => false,
                'ambang_alpha' => $threshold,
                'keputusan' => 'Varians skor total responden bernilai nol (seluruh jawaban identik), sehingga Alfa Cronbach tidak terdefinisi.',
                'item_total' => [],
            ];
        }

        $sumItemVariances = 0.0;
        $itemDetails = [];

        for ($j = 0; $j < $k; $j++) {
            $col = array_column($matrix, $j);
            $restTotals = [];
            for ($i = 0; $i < $n; $i++) {
                $restTotals[$i] = $totals[$i] - $col[$i];
            }

            $itemVar = $this->sampleVariance($col);
            $sumItemVariances += $itemVar;

            $itemDetails[] = [
                'nomor_butir' => $j + 1,
                'mean' => array_sum($col) / $n,
                'sd' => sqrt($itemVar),
                'r_butir_total_terkoreksi' => $this->pearsonCorrelation($col, $restTotals),
                'r_butir_total' => $this->pearsonCorrelation($col, $totals),
            ];
        }

        $alpha = ($k / ($k - 1.0)) * (1.0 - ($sumItemVariances / $totalVariance));
        $reliabel = $alpha >= $threshold;

        return [
            'insufficient_data' => false,
            'n_responden' => $n,
            'k_butir' => $k,
            'cronbach_alpha' => $alpha,
            'reliabel' => $reliabel,
            'ambang_alpha' => $threshold,
            'keputusan' => $reliabel
                ? 'Instrumen Reliabel (Alfa Cronbach ≥ 0,70).'
                : 'Instrumen Belum Memenuhi Ambang Reliabilitas (Alfa Cronbach < 0,70).',
            'item_total' => $itemDetails,
        ];
    }

    /**
     * Balik arah skor butir genap SUS (6 - nilai) agar searah positif sebelum uji reliabilitas & korelasi butir-total.
     *
     * @param  list<int|float>  $rawSusRow  10 butir SUS urutan 1..10
     * @return list<float>
     */
    public function alignSusDirection(array $rawSusRow): array
    {
        if (count($rawSusRow) !== 10) {
            throw new InvalidArgumentException('Baris SUS harus terdiri atas 10 butir.');
        }

        $aligned = [];
        foreach (array_values($rawSusRow) as $zeroIdx => $val) {
            $itemNo = $zeroIdx + 1;
            $v = (float) $val;
            $aligned[] = ($itemNo % 2 === 0) ? (6.0 - $v) : $v;
        }

        return $aligned;
    }

    /**
     * @param  list<float>  $x
     * @param  list<float>  $y
     */
    public function pearsonCorrelation(array $x, array $y): ?float
    {
        $n = count($x);
        if ($n < 2 || $n !== count($y)) {
            return null;
        }

        $meanX = array_sum($x) / $n;
        $meanY = array_sum($y) / $n;

        $cov = 0.0;
        $ssX = 0.0;
        $ssY = 0.0;

        for ($i = 0; $i < $n; $i++) {
            $dx = $x[$i] - $meanX;
            $dy = $y[$i] - $meanY;
            $cov += $dx * $dy;
            $ssX += $dx * $dx;
            $ssY += $dy * $dy;
        }

        $denom = sqrt($ssX * $ssY);
        if ($denom <= self::EPSILON) {
            return null;
        }

        return max(-1.0, min(1.0, $cov / $denom));
    }

    /**
     * @param  list<float>  $values
     */
    private function sampleVariance(array $values): float
    {
        $n = count($values);
        if ($n < 2) {
            return 0.0;
        }

        $mean = array_sum($values) / $n;
        $ss = 0.0;
        foreach ($values as $v) {
            $ss += ($v - $mean) ** 2;
        }

        return $ss / ($n - 1.0);
    }
}
