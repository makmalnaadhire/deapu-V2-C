<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Pure functions tanpa query basis data untuk seluruh rumus evaluasi DEAPU (PRD Bagian 4.3).
 * Seluruh perhitungan disimpan dan dikembalikan dalam presisi penuh (double/float).
 */
class IndexCalculator
{
    private const EPSILON = 1e-12;

    /**
     * Hitung rata-rata masalah unik (x) per halaman aktif pada sebuah situs.
     *
     * @param  list<int|float>  $uniqueIssueCountsPerPage
     */
    public function calculateRawAccessibility(array $uniqueIssueCountsPerPage): float
    {
        if ($uniqueIssueCountsPerPage === []) {
            return 0.0;
        }

        $sum = 0.0;
        foreach ($uniqueIssueCountsPerPage as $count) {
            $sum += (float) $count;
        }

        return $sum / count($uniqueIssueCountsPerPage);
    }

    /**
     * Hitung Indeks Aksesibilitas (IA) satu situs:
     * IA = ((max - x) / (max - min)) * 100
     * Edge case: Jika max == min, IA = 100.0
     */
    public function calculateIA(float $x, float $min, float $max): float
    {
        if (abs($max - $min) < self::EPSILON) {
            return 100.0;
        }

        return (($max - $x) / ($max - $min)) * 100.0;
    }

    /**
     * Hitung IA secara serentak untuk seluruh situs aktif dalam satu snapshot.
     *
     * @param  array<int|string, float|int>  $rawScoresByKey
     * @return array{
     *     scores: array<int|string, float>,
     *     min: float,
     *     max: float,
     *     is_uniform: bool,
     *     warning: ?string
     * }
     */
    public function calculateIABatch(array $rawScoresByKey): array
    {
        if ($rawScoresByKey === []) {
            return [
                'scores' => [],
                'min' => 0.0,
                'max' => 0.0,
                'is_uniform' => false,
                'warning' => null,
            ];
        }

        $floatScores = array_map(static fn ($val): float => (float) $val, $rawScoresByKey);
        $min = (float) min($floatScores);
        $max = (float) max($floatScores);
        $isUniform = abs($max - $min) < self::EPSILON;

        $iaScores = [];
        foreach ($floatScores as $key => $x) {
            $iaScores[$key] = $this->calculateIA($x, $min, $max);
        }

        return [
            'scores' => $iaScores,
            'min' => $min,
            'max' => $max,
            'is_uniform' => $isUniform,
            'warning' => $isUniform
                ? 'Seluruh situs aktif memiliki rata-rata pelanggaran aksesibilitas yang sama (max == min), sehingga IA ditetapkan 100,0.'
                : null,
        ];
    }

    /**
     * Hitung nilai median dari daftar angka percobaan (misal 1-3 percobaan Lighthouse).
     *
     * @param  list<int|float>  $values
     */
    public function calculateMedian(array $values): float
    {
        if ($values === []) {
            throw new InvalidArgumentException('Daftar nilai untuk perhitungan median tidak boleh kosong.');
        }

        $sorted = array_map(static fn ($val): float => (float) $val, array_values($values));
        sort($sorted, SORT_NUMERIC);

        $count = count($sorted);
        $mid = intdiv($count, 2);

        if ($count % 2 === 1) {
            return $sorted[$mid];
        }

        return ($sorted[$mid - 1] + $sorted[$mid]) / 2.0;
    }

    /**
     * Hitung Indeks Performa (IP) dari rata-rata median seluler dan rata-rata median komputer:
     * IP = (S_seluler + S_komputer) / 2
     */
    public function calculateIP(float $mobileSiteMean, float $desktopSiteMean): float
    {
        return ($mobileSiteMean + $desktopSiteMean) / 2.0;
    }

    /**
     * Hitung Indeks Performa (IP) langsung dari kumpulan skor percobaan per halaman.
     *
     * @param  list<list<int|float>>  $mobileRunsPerPage
     * @param  list<list<int|float>>  $desktopRunsPerPage
     */
    public function calculateIPFromPageRuns(array $mobileRunsPerPage, array $desktopRunsPerPage): float
    {
        if ($mobileRunsPerPage === [] || $desktopRunsPerPage === []) {
            throw new InvalidArgumentException('Data percobaan seluler dan komputer tidak boleh kosong.');
        }

        $mobileMedians = array_map(fn (array $runs): float => $this->calculateMedian($runs), $mobileRunsPerPage);
        $desktopMedians = array_map(fn (array $runs): float => $this->calculateMedian($runs), $desktopRunsPerPage);

        $sSeluler = array_sum($mobileMedians) / count($mobileMedians);
        $sKomputer = array_sum($desktopMedians) / count($desktopMedians);

        return $this->calculateIP($sSeluler, $sKomputer);
    }

    /**
     * Hitung skor System Usability Scale (SUS) satu responden valid:
     * SUS = 2.5 * (sum(b_ganjil - 1) + sum(5 - b_genap))
     *
     * @param  array<int, int|float>  $answers  10 jawaban bernilai 1..5 (indeks 0..9 atau nomor butir 1..10)
     */
    public function calculateSUS(array $answers): float
    {
        if (count($answers) !== 10) {
            throw new InvalidArgumentException('Instrumen SUS wajib terdiri atas tepat 10 butir jawaban.');
        }

        $ordered = [];
        $hasOneBasedKeys = true;
        for ($i = 1; $i <= 10; $i++) {
            if (! array_key_exists($i, $answers)) {
                $hasOneBasedKeys = false;
                break;
            }
        }

        if ($hasOneBasedKeys) {
            for ($i = 1; $i <= 10; $i++) {
                $ordered[] = (float) $answers[$i];
            }
        } else {
            foreach (array_values($answers) as $val) {
                $ordered[] = (float) $val;
            }
        }

        $oddContribution = 0.0;
        $evenContribution = 0.0;

        foreach ($ordered as $zeroIndex => $value) {
            if ($value < 1.0 || $value > 5.0) {
                throw new InvalidArgumentException('Nilai jawaban SUS harus berada pada rentang 1 sampai 5.');
            }

            $itemNumber = $zeroIndex + 1;
            if ($itemNumber % 2 === 1) {
                $oddContribution += ($value - 1.0);
            } else {
                $evenContribution += (5.0 - $value);
            }
        }

        return 2.5 * ($oddContribution + $evenContribution);
    }

    /**
     * Hitung Indeks Usability (IU):
     * IU = (SUS_bar + ((N_bar - 1) / 4) * 100) / 2
     */
    public function calculateIU(float $susMean, float $nielsenMean): float
    {
        $normalizedNielsen = (($nielsenMean - 1.0) / 4.0) * 100.0;

        return ($susMean + $normalizedNielsen) / 2.0;
    }

    /**
     * Hitung IU dari daftar responden valid (masing-masing memiliki 10 jawaban SUS & 18 jawaban Nielsen).
     *
     * @param  list<array{sus: array<int, int|float>, nielsen: array<int, int|float>}>  $validResponses
     */
    public function calculateIUFromResponses(array $validResponses): float
    {
        if ($validResponses === []) {
            throw new InvalidArgumentException('Daftar responden survei valid tidak boleh kosong.');
        }

        $susScores = [];
        $nielsenTotal = 0.0;
        $nielsenCount = 0;

        foreach ($validResponses as $response) {
            $susScores[] = $this->calculateSUS($response['sus']);

            if (count($response['nielsen']) !== 18) {
                throw new InvalidArgumentException('Instrumen Heuristik Nielsen wajib terdiri atas tepat 18 butir jawaban.');
            }

            foreach ($response['nielsen'] as $val) {
                $floatVal = (float) $val;
                if ($floatVal < 1.0 || $floatVal > 5.0) {
                    throw new InvalidArgumentException('Nilai jawaban Nielsen harus berada pada rentang 1 sampai 5.');
                }
                $nielsenTotal += $floatVal;
                $nielsenCount++;
            }
        }

        $susBar = array_sum($susScores) / count($susScores);
        $nBar = $nielsenTotal / $nielsenCount;

        return $this->calculateIU($susBar, $nBar);
    }

    /**
     * Hitung Indeks Prioritas Perbaikan (IPP Penuh - 3 dimensi):
     * Default bobot setara memakai pecahan eksak 1/3 (bukan 0.33).
     * IPP = w_a * (100 - IA) + w_p * (100 - IP) + w_u * (100 - IU)
     */
    public function calculateIPP(
        float $ia,
        float $ip,
        float $iu,
        float $wA = 1.0 / 3.0,
        float $wP = 1.0 / 3.0,
        float $wU = 1.0 / 3.0
    ): float {
        return ($wA * (100.0 - $ia))
            + ($wP * (100.0 - $ip))
            + ($wU * (100.0 - $iu));
    }

    /**
     * Hitung Indeks Prioritas Perbaikan Teknis (IPP Teknis - 2 dimensi untuk disurvei = false):
     * IPP_Teknis = 0.5 * (100 - IA) + 0.5 * (100 - IP)
     */
    public function calculateIPPTeknis(float $ia, float $ip): float
    {
        return (0.5 * (100.0 - $ia)) + (0.5 * (100.0 - $ip));
    }
}
