<?php

namespace App\Services;

use App\Models\ManualVerification;
use App\Models\UniqueIssue;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;

class VerificationService
{
    public const TOOLS = ['axe', 'wave', 'equal_access'];

    /** Total kriteria kesuksesan baku pada standar WCAG 2.1 Level A (30) + Level AA (20). */
    public const WCAG_21_A_AA_TOTAL_CRITERIA = 50;

    /**
     * Hitung ukuran sampel ±10% sesuai rumus: max(1, ceil(n * 0.10)) untuk n > 0.
     */
    public function calculateSampleSize(int $populationCount): int
    {
        if ($populationCount <= 0) {
            return 0;
        }

        return min($populationCount, max(1, (int) ceil($populationCount * 0.10)));
    }

    /**
     * Ambil sampel ID secara deterministik menggunakan \Random\Engine\Mt19937 berbasis seed.
     *
     * @param  list<int>  $orderedIds
     * @return list<int>
     */
    public function sampleIdsDeterministically(array $orderedIds, int $seed): array
    {
        if ($orderedIds === []) {
            return [];
        }

        $ids = array_values($orderedIds);
        sort($ids, SORT_NUMERIC);

        $sampleSize = $this->calculateSampleSize(count($ids));
        $randomizer = new Randomizer(new Mt19937($seed));
        $shuffled = $randomizer->shuffleArray($ids);

        $picked = array_slice($shuffled, 0, $sampleSize);
        sort($picked, SORT_NUMERIC);

        return $picked;
    }

    /**
     * Bangkitkan antrean sampel verifikasi manual ±10% per alat secara deterministik dan simpan ke DB.
     *
     * @return array{seed: int, per_alat: array<string, array{populasi: int, sampel: int}>, total_sampel: int}
     */
    public function generateSamples(?int $seed = null): array
    {
        $resolvedSeed = $seed ?? random_int(100000, 999999999);

        $toolOffsets = [
            'axe' => 0,
            'wave' => 10007,
            'equal_access' => 20011,
        ];

        $toolColumns = [
            'axe' => 'terdeteksi_axe',
            'wave' => 'terdeteksi_wave',
            'equal_access' => 'terdeteksi_equal_access',
        ];

        return DB::transaction(function () use ($resolvedSeed, $toolOffsets, $toolColumns): array {
            ManualVerification::query()->delete();

            $summaryPerTool = [];
            $totalSampled = 0;

            foreach (self::TOOLS as $tool) {
                $column = $toolColumns[$tool];
                $issueIds = UniqueIssue::query()
                    ->where($column, true)
                    ->orderBy('id')
                    ->pluck('id')
                    ->map(static fn ($id): int => (int) $id)
                    ->all();

                $population = count($issueIds);
                $sampledIds = $this->sampleIdsDeterministically($issueIds, $resolvedSeed + $toolOffsets[$tool]);

                foreach ($sampledIds as $issueId) {
                    ManualVerification::create([
                        'unique_issue_id' => $issueId,
                        'alat_sampel' => $tool,
                        'hasil' => 'menunggu',
                        'catatan' => null,
                        'user_id' => null,
                        'seed' => $resolvedSeed,
                    ]);
                }

                $sampleCount = count($sampledIds);
                $totalSampled += $sampleCount;
                $summaryPerTool[$tool] = [
                    'populasi' => $population,
                    'sampel' => $sampleCount,
                ];
            }

            return [
                'seed' => $resolvedSeed,
                'per_alat' => $summaryPerTool,
                'total_sampel' => $totalSampled,
            ];
        });
    }

    /**
     * Perbarui hasil verifikasi manual satu sampel.
     */
    public function recordVerification(
        ManualVerification $verification,
        string $hasil,
        ?string $catatan,
        int $userId
    ): ManualVerification {
        $verification->update([
            'hasil' => $hasil,
            'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
            'user_id' => $userId,
        ]);

        return $verification->fresh();
    }

    /**
     * Hitung ringkasan metrik Ketepatan (Precision) per alat dan Cakupan kriteria WCAG 2.1 Level A+AA.
     *
     * @return array{
     *     current_seed: ?int,
     *     ketepatan_per_alat: array<string, array<string, mixed>>,
     *     cakupan_wcag: array<string, mixed>
     * }
     */
    public function getSummaryMetrics(): array
    {
        $allVerifications = ManualVerification::query()->get();
        $currentSeed = $allVerifications->isNotEmpty() ? (int) $allVerifications->first()->seed : null;

        $allIssues = UniqueIssue::query()->get([
            'id',
            'kriteria_wcag',
            'terdeteksi_axe',
            'terdeteksi_wave',
            'terdeteksi_equal_access',
        ]);

        $totalUniqueIssues = $allIssues->count();
        $unionCriteria = $allIssues->pluck('kriteria_wcag')
            ->map(static fn ($c): string => trim((string) $c))
            ->filter(static fn (string $c): bool => $c !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();
        $unionCriteriaCount = count($unionCriteria);

        $toolLabels = [
            'axe' => 'axe DevTools',
            'wave' => 'WAVE',
            'equal_access' => 'IBM Equal Access',
        ];
        $toolColumns = [
            'axe' => 'terdeteksi_axe',
            'wave' => 'terdeteksi_wave',
            'equal_access' => 'terdeteksi_equal_access',
        ];

        $precisionByTool = [];
        $coverageByTool = [];

        foreach (self::TOOLS as $tool) {
            $toolSamples = $allVerifications->where('alat_sampel', $tool);
            $benar = $toolSamples->where('hasil', 'benar_masalah')->count();
            $palsu = $toolSamples->where('hasil', 'positif_palsu')->count();
            $menunggu = $toolSamples->where('hasil', 'menunggu')->count();
            $selesai = $benar + $palsu;

            $ketepatan = $selesai > 0 ? ($benar / $selesai) * 100.0 : null;
            $positifPalsuRate = $selesai > 0 ? ($palsu / $selesai) * 100.0 : null;

            $col = $toolColumns[$tool];
            $toolIssues = $allIssues->where($col, true);
            $toolIssueCount = $toolIssues->count();
            $toolCriteria = $toolIssues->pluck('kriteria_wcag')
                ->map(static fn ($c): string => trim((string) $c))
                ->filter(static fn (string $c): bool => $c !== '')
                ->unique()
                ->sort()
                ->values()
                ->all();
            $toolCriteriaCount = count($toolCriteria);

            $precisionByTool[$tool] = [
                'kode' => $tool,
                'label' => $toolLabels[$tool],
                'populasi_masalah' => $toolIssueCount,
                'total_sampel' => $toolSamples->count(),
                'benar_masalah' => $benar,
                'positif_palsu' => $palsu,
                'menunggu' => $menunggu,
                'selesai' => $selesai,
                'ketepatan_persen' => $ketepatan,
                'positif_palsu_persen' => $positifPalsuRate,
            ];

            $coverageByTool[$tool] = [
                'kode' => $tool,
                'label' => $toolLabels[$tool],
                'jumlah_masalah_terdeteksi' => $toolIssueCount,
                'proporsi_masalah_persen' => $totalUniqueIssues > 0
                    ? ($toolIssueCount / $totalUniqueIssues) * 100.0
                    : 0.0,
                'jumlah_kriteria_wcag' => $toolCriteriaCount,
                'daftar_kriteria' => $toolCriteria,
                'cakupan_terhadap_union_persen' => $unionCriteriaCount > 0
                    ? ($toolCriteriaCount / $unionCriteriaCount) * 100.0
                    : 0.0,
                'cakupan_terhadap_standar_50_persen' => ($toolCriteriaCount / self::WCAG_21_A_AA_TOTAL_CRITERIA) * 100.0,
            ];
        }

        return [
            'current_seed' => $currentSeed,
            'ketepatan_per_alat' => $precisionByTool,
            'cakupan_wcag' => [
                'total_masalah_unik_gabungan' => $totalUniqueIssues,
                'total_kriteria_union' => $unionCriteriaCount,
                'daftar_kriteria_union' => $unionCriteria,
                'total_kriteria_standar_wcag_a_aa' => self::WCAG_21_A_AA_TOTAL_CRITERIA,
                'cakupan_gabungan_terhadap_standar_50_persen' => ($unionCriteriaCount / self::WCAG_21_A_AA_TOTAL_CRITERIA) * 100.0,
                'per_alat' => $coverageByTool,
            ],
        ];
    }
}
