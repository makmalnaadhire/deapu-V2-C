<?php

namespace App\Services;

use App\Exceptions\PageSpeedScanException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PageSpeedScannerService
{
    public const ENDPOINT = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

    private const MAX_FINDINGS_PER_CATEGORY = 25;

    private const FAILING_SCORE_THRESHOLD = 0.90;

    private const EXCLUDED_PERFORMANCE_AUDIT_IDS = [
        'largest-contentful-paint',
        'first-contentful-paint',
        'cumulative-layout-shift',
        'total-blocking-time',
        'speed-index',
    ];

    private const METRIC_DEFINITIONS = [
        'lcp' => [
            'audit_id' => 'largest-contentful-paint',
            'label' => 'Largest Contentful Paint (LCP)',
            'short_label' => 'LCP',
            'unit' => 'ms',
        ],
        'fcp' => [
            'audit_id' => 'first-contentful-paint',
            'label' => 'First Contentful Paint (FCP)',
            'short_label' => 'FCP',
            'unit' => 'ms',
        ],
        'cls' => [
            'audit_id' => 'cumulative-layout-shift',
            'label' => 'Cumulative Layout Shift (CLS)',
            'short_label' => 'CLS',
            'unit' => 'unitless',
        ],
        'tbt' => [
            'audit_id' => 'total-blocking-time',
            'label' => 'Total Blocking Time (TBT)',
            'short_label' => 'TBT',
            'unit' => 'ms',
        ],
        'speed_index' => [
            'audit_id' => 'speed-index',
            'label' => 'Speed Index',
            'short_label' => 'Speed Index',
            'unit' => 'ms',
        ],
    ];

    private const METRIC_THRESHOLDS = [
        'mobile' => [
            'lcp' => ['good_max' => 2500.0, 'poor_min' => 4000.0, 'threshold_label' => 'Ideal <= 2,5 dtk'],
            'fcp' => ['good_max' => 1800.0, 'poor_min' => 3000.0, 'threshold_label' => 'Ideal <= 1,8 dtk'],
            'cls' => ['good_max' => 0.1, 'poor_min' => 0.25, 'threshold_label' => 'Ideal <= 0,100'],
            'tbt' => ['good_max' => 200.0, 'poor_min' => 600.0, 'threshold_label' => 'Ideal <= 200 ms'],
            'speed_index' => ['good_max' => 3400.0, 'poor_min' => 5800.0, 'threshold_label' => 'Ideal <= 3,4 dtk'],
        ],
        'desktop' => [
            'lcp' => ['good_max' => 1200.0, 'poor_min' => 2400.0, 'threshold_label' => 'Ideal <= 1,2 dtk'],
            'fcp' => ['good_max' => 900.0, 'poor_min' => 1600.0, 'threshold_label' => 'Ideal <= 0,9 dtk'],
            'cls' => ['good_max' => 0.1, 'poor_min' => 0.25, 'threshold_label' => 'Ideal <= 0,100'],
            'tbt' => ['good_max' => 150.0, 'poor_min' => 350.0, 'threshold_label' => 'Ideal <= 150 ms'],
            'speed_index' => ['good_max' => 1300.0, 'poor_min' => 2300.0, 'threshold_label' => 'Ideal <= 1,3 dtk'],
        ],
    ];

    /**
     * @return array{
     *     performance_score: int|null,
     *     accessibility_score: int|null,
     *     best_practices_score: int|null,
     *     seo_score: int|null,
     *     metrics: array<string, array<string, mixed>>,
     *     audits: array{performance: array<int, array<string, mixed>>, accessibility: array<int, array<string, mixed>>}
     * }
     */
    public function scan(string $url, string $strategy = 'mobile'): array
    {
        if (! in_array($strategy, ['mobile', 'desktop'], true)) {
            throw new PageSpeedScanException('Strategi perangkat tidak valid. Pilih mobile atau desktop.');
        }

        $apiKey = trim((string) config('services.pagespeed.key', ''));
        $requestUrl = $this->buildRequestUrl($url, $strategy, $apiKey);

        try {
            $response = Http::connectTimeout(10)
                ->timeout(50)
                ->acceptJson()
                ->get($requestUrl);
        } catch (ConnectionException) {
            // Jangan lampirkan exception mentah sebagai $previous agar query ?key=... tidak pernah bocor ke log.
            Log::warning('Koneksi ke Google PageSpeed Insights habis waktu atau terputus.', [
                'strategy' => $strategy,
            ]);

            throw new PageSpeedScanException(
                'Waktu pemindaian habis atau koneksi ke Google PageSpeed Insights terputus. Silakan coba kembali beberapa saat lagi.'
            );
        } catch (Throwable $exception) {
            if ($exception instanceof PageSpeedScanException) {
                throw $exception;
            }

            Log::warning('Permintaan ke Google PageSpeed Insights gagal dieksekusi.', [
                'strategy' => $strategy,
                'exception' => $exception::class,
                'detail' => $this->redactSecrets($exception->getMessage(), $apiKey),
            ]);

            throw new PageSpeedScanException(
                'Permintaan ke layanan Google PageSpeed Insights gagal diproses. Silakan coba kembali beberapa saat lagi.'
            );
        }

        if (! $response->successful()) {
            throw new PageSpeedScanException($this->resolveHttpErrorMessage($response->status()));
        }

        $payload = $response->json();
        if (! is_array($payload) || ! isset($payload['lighthouseResult']) || ! is_array($payload['lighthouseResult'])) {
            throw new PageSpeedScanException('Respons Google PageSpeed Insights tidak memuat hasil evaluasi Lighthouse yang valid.');
        }

        $lighthouse = $payload['lighthouseResult'];
        $categories = is_array($lighthouse['categories'] ?? null) ? $lighthouse['categories'] : [];
        $auditsMap = is_array($lighthouse['audits'] ?? null) ? $lighthouse['audits'] : [];

        $performanceScore = $this->parseCategoryScore($categories['performance']['score'] ?? null);
        $accessibilityScore = $this->parseCategoryScore($categories['accessibility']['score'] ?? null);
        $bestPracticesScore = $this->parseCategoryScore($categories['best-practices']['score'] ?? null);
        $seoScore = $this->parseCategoryScore($categories['seo']['score'] ?? null);

        $runtimeErrorCode = $lighthouse['runtimeError']['code'] ?? null;
        if (
            is_string($runtimeErrorCode)
            && $runtimeErrorCode !== ''
            && $runtimeErrorCode !== 'NO_ERROR'
            && $performanceScore === null
            && $accessibilityScore === null
        ) {
            throw new PageSpeedScanException('Halaman target gagal dimuat oleh mesin Google Lighthouse. Pastikan situs aktif dan dapat diakses publik.');
        }

        return [
            'performance_score' => $performanceScore,
            'accessibility_score' => $accessibilityScore,
            'best_practices_score' => $bestPracticesScore,
            'seo_score' => $seoScore,
            'metrics' => $this->extractMetrics($auditsMap, $strategy),
            'audits' => [
                'performance' => $this->extractFailingAudits($categories['performance'] ?? [], $auditsMap, 'performance'),
                'accessibility' => $this->extractFailingAudits($categories['accessibility'] ?? [], $auditsMap, 'accessibility'),
            ],
        ];
    }

    private function buildRequestUrl(string $url, string $strategy, string $apiKey): string
    {
        // Google PSI API v5 mewajibkan parameter category berulang tanpa kurung siku indeks PHP.
        $queryParts = [
            'url='.rawurlencode($url),
            'strategy='.rawurlencode($strategy),
            'locale=id',
            'category=performance',
            'category=accessibility',
            'category=best-practices',
            'category=seo',
        ];

        if ($apiKey !== '') {
            $queryParts[] = 'key='.rawurlencode($apiKey);
        }

        return self::ENDPOINT.'?'.implode('&', $queryParts);
    }

    private function redactSecrets(string $message, string $apiKey): string
    {
        $redacted = (string) preg_replace('/([?&]key=)[^&\s"\']+/i', '$1[REDACTED]', $message);

        if ($apiKey !== '') {
            $redacted = str_replace([$apiKey, rawurlencode($apiKey)], '[REDACTED]', $redacted);
        }

        return $redacted;
    }

    private function resolveHttpErrorMessage(int $status): string
    {
        return match (true) {
            $status === 400 => 'Alamat URL gagal diproses oleh Google PageSpeed Insights. Pastikan halaman dapat diakses secara publik.',
            $status === 429 => 'Batas kuota Google PageSpeed Insights sedang penuh. Silakan tunggu beberapa menit sebelum memindai ulang.',
            $status >= 500 => "Layanan Google PageSpeed Insights sedang mengalami gangguan (HTTP {$status}). Silakan coba kembali beberapa saat lagi.",
            default => "Permintaan ke Google PageSpeed Insights gagal diproses (HTTP {$status}).",
        };
    }

    private function parseCategoryScore(mixed $rawScore): ?int
    {
        if (! is_numeric($rawScore)) {
            return null;
        }

        $percentage = ((float) $rawScore) * 100.0;
        $rounded = (int) round($percentage, 0, PHP_ROUND_HALF_UP);

        return max(0, min(100, $rounded));
    }

    /**
     * @param  array<string, mixed>  $auditsMap
     * @return array<string, array<string, mixed>>
     */
    private function extractMetrics(array $auditsMap, string $strategy = 'mobile'): array
    {
        $metrics = [];
        $strategyThresholds = self::METRIC_THRESHOLDS[$strategy] ?? self::METRIC_THRESHOLDS['mobile'];

        foreach (self::METRIC_DEFINITIONS as $key => $def) {
            $threshold = $strategyThresholds[$key];
            $audit = is_array($auditsMap[$def['audit_id']] ?? null) ? $auditsMap[$def['audit_id']] : [];
            $numericValue = isset($audit['numericValue']) && is_numeric($audit['numericValue'])
                ? (float) $audit['numericValue']
                : null;
            $score = isset($audit['score']) && is_numeric($audit['score'])
                ? (float) $audit['score']
                : null;

            $metrics[$key] = [
                'key' => $key,
                'audit_id' => $def['audit_id'],
                'label' => $def['label'],
                'short_label' => $def['short_label'],
                'numeric_value' => $numericValue,
                'unit' => $def['unit'],
                'display_value' => $this->normalizeDisplayValue((string) ($audit['displayValue'] ?? '')),
                'score' => $score,
                'status' => $this->resolveMetricStatus($score, $numericValue, $threshold['good_max'], $threshold['poor_min']),
                'threshold_label' => $threshold['threshold_label'],
            ];
        }

        return $metrics;
    }

    private function resolveMetricStatus(?float $score, ?float $numericValue, float $goodMax, float $poorMin): string
    {
        if ($score !== null) {
            if ($score >= self::FAILING_SCORE_THRESHOLD) {
                return 'baik';
            }
            if ($score >= 0.5) {
                return 'perlu_perbaikan';
            }

            return 'kritis';
        }

        if ($numericValue === null) {
            return 'tidak_tersedia';
        }

        if ($numericValue <= $goodMax) {
            return 'baik';
        }
        if ($numericValue < $poorMin) {
            return 'perlu_perbaikan';
        }

        return 'kritis';
    }

    /**
     * @param  array<string, mixed>  $categoryData
     * @param  array<string, mixed>  $auditsMap
     * @return array<int, array<string, mixed>>
     */
    private function extractFailingAudits(array $categoryData, array $auditsMap, string $categoryKey): array
    {
        $auditRefs = is_array($categoryData['auditRefs'] ?? null) ? $categoryData['auditRefs'] : [];
        $findings = [];
        $seenIds = [];

        foreach ($auditRefs as $ref) {
            if (! is_array($ref) || empty($ref['id']) || ! is_string($ref['id'])) {
                continue;
            }

            $auditId = $ref['id'];
            if (isset($seenIds[$auditId]) || ! isset($auditsMap[$auditId]) || ! is_array($auditsMap[$auditId])) {
                continue;
            }

            if ($categoryKey === 'performance' && in_array($auditId, self::EXCLUDED_PERFORMANCE_AUDIT_IDS, true)) {
                continue;
            }

            $audit = $auditsMap[$auditId];
            if (! $this->isFailingAudit($audit)) {
                continue;
            }

            $seenIds[$auditId] = true;
            $weight = isset($ref['weight']) && is_numeric($ref['weight']) ? (float) $ref['weight'] : 0.0;
            $score = (float) $audit['score'];
            $overallSavingsMs = isset($audit['details']['overallSavingsMs']) && is_numeric($audit['details']['overallSavingsMs'])
                ? (float) $audit['details']['overallSavingsMs']
                : 0.0;
            $metricSavingsTotalMs = $this->extractMaxMetricSavingsMs($audit, $overallSavingsMs);

            $itemsCount = isset($audit['details']['items']) && is_array($audit['details']['items'])
                ? count($audit['details']['items'])
                : null;

            $impact = $categoryKey === 'accessibility'
                ? $this->resolveAccessibilityImpact($audit, $weight, $score)
                : $this->resolvePerformanceImpact($auditId, $audit, $score, $overallSavingsMs);

            $findings[] = [
                'id' => $auditId,
                'title' => $this->cleanTitle((string) ($audit['title'] ?? $auditId)),
                'description' => $this->cleanDescription((string) ($audit['description'] ?? '')),
                'display_value' => $this->normalizeDisplayValue((string) ($audit['displayValue'] ?? '')),
                'score' => $score,
                'impact' => $impact,
                'savings_ms' => $metricSavingsTotalMs > 0 ? $metricSavingsTotalMs : null,
                'items_count' => $itemsCount,
                '_priority_order' => $this->priorityOrder($impact),
                '_sort_savings' => $metricSavingsTotalMs,
                '_sort_weight' => $weight,
            ];
        }

        usort($findings, static function (array $a, array $b): int {
            if ($a['_priority_order'] !== $b['_priority_order']) {
                return $a['_priority_order'] <=> $b['_priority_order'];
            }

            if ($a['score'] !== $b['score']) {
                return $a['score'] <=> $b['score'];
            }

            if ($a['_sort_savings'] !== $b['_sort_savings']) {
                return $b['_sort_savings'] <=> $a['_sort_savings'];
            }

            if ($a['_sort_weight'] !== $b['_sort_weight']) {
                return $b['_sort_weight'] <=> $a['_sort_weight'];
            }

            return strcmp((string) $a['id'], (string) $b['id']);
        });

        $sliced = array_slice($findings, 0, self::MAX_FINDINGS_PER_CATEGORY);

        return array_map(static function (array $item): array {
            unset($item['_priority_order'], $item['_sort_savings'], $item['_sort_weight']);

            return $item;
        }, $sliced);
    }

    /**
     * @param  array<string, mixed>  $audit
     */
    private function isFailingAudit(array $audit): bool
    {
        $displayMode = (string) ($audit['scoreDisplayMode'] ?? '');
        if (in_array($displayMode, ['notApplicable', 'manual', 'informative'], true)) {
            return false;
        }

        $score = $audit['score'] ?? null;

        return $score !== null && is_numeric($score) && (float) $score < self::FAILING_SCORE_THRESHOLD;
    }

    /**
     * @param  array<string, mixed>  $audit
     */
    private function extractMaxMetricSavingsMs(array $audit, float $overallSavingsMs): float
    {
        $metricSavings = is_array($audit['metricSavings'] ?? null) ? $audit['metricSavings'] : [];
        $lcpMs = isset($metricSavings['LCP']) && is_numeric($metricSavings['LCP']) ? (float) $metricSavings['LCP'] : 0.0;
        $fcpMs = isset($metricSavings['FCP']) && is_numeric($metricSavings['FCP']) ? (float) $metricSavings['FCP'] : 0.0;
        $tbtMs = isset($metricSavings['TBT']) && is_numeric($metricSavings['TBT']) ? (float) $metricSavings['TBT'] : 0.0;

        return max($overallSavingsMs, $lcpMs, $fcpMs, $tbtMs);
    }

    /**
     * @param  array<string, mixed>  $audit
     */
    private function resolveAccessibilityImpact(array $audit, float $weight, float $score): string
    {
        $rawImpact = strtolower(trim((string) ($audit['details']['debugData']['impact'] ?? '')));

        return match ($rawImpact) {
            'critical' => 'Kritis',
            'serious' => 'Serius',
            'moderate' => 'Sedang',
            'minor' => 'Ringan',
            default => match (true) {
                $weight >= 10.0 => 'Kritis',
                $weight >= 7.0 || $score == 0.0 => 'Serius',
                $weight >= 3.0 || $score < 0.5 => 'Sedang',
                default => 'Ringan',
            },
        };
    }

    /**
     * @param  array<string, mixed>  $audit
     */
    private function resolvePerformanceImpact(string $auditId, array $audit, float $score, float $overallSavingsMs): string
    {
        $metricSavings = is_array($audit['metricSavings'] ?? null) ? $audit['metricSavings'] : [];
        $lcpMs = isset($metricSavings['LCP']) && is_numeric($metricSavings['LCP']) ? (float) $metricSavings['LCP'] : 0.0;
        $fcpMs = isset($metricSavings['FCP']) && is_numeric($metricSavings['FCP']) ? (float) $metricSavings['FCP'] : 0.0;
        $tbtMs = isset($metricSavings['TBT']) && is_numeric($metricSavings['TBT']) ? (float) $metricSavings['TBT'] : 0.0;
        $clsVal = isset($metricSavings['CLS']) && is_numeric($metricSavings['CLS']) ? (float) $metricSavings['CLS'] : 0.0;

        // Audit *-insight pada Lighthouse 12 memakai skor biner 0; klasifikasikan dari besaran metricSavings.
        if (str_ends_with($auditId, '-insight')) {
            if ($lcpMs >= 500.0 || $fcpMs >= 500.0 || $tbtMs >= 200.0 || $clsVal >= 0.10 || $overallSavingsMs >= 500.0) {
                return 'Kritis';
            }

            if ($score >= 0.75 && $lcpMs == 0.0 && $fcpMs == 0.0 && $tbtMs == 0.0 && $overallSavingsMs < 150.0) {
                return 'Ringan';
            }

            return 'Sedang';
        }

        $maxLatencySavingsMs = max($overallSavingsMs, $lcpMs, $fcpMs);

        if ($score < 0.50 || $maxLatencySavingsMs >= 500.0 || $tbtMs >= 200.0) {
            return 'Kritis';
        }

        if ($score < 0.75 || $maxLatencySavingsMs >= 150.0 || $tbtMs >= 50.0) {
            return 'Sedang';
        }

        return 'Ringan';
    }

    private function priorityOrder(string $impact): int
    {
        return match ($impact) {
            'Kritis' => 1,
            'Serius' => 2,
            'Sedang' => 3,
            default => 4,
        };
    }

    private function normalizeDisplayValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        // Normalkan spasi non-breaking dari ICU Lighthouse locale=id serta satuan "md" (milidetik) menjadi "ms".
        $normalizedSpaces = (string) preg_replace('/[\x{00A0}\x{202F}]+/u', ' ', $value);
        $normalizedUnit = (string) preg_replace('/(\d)\s+md\b/iu', '$1 ms', $normalizedSpaces);

        return trim((string) preg_replace('/\s+/', ' ', $normalizedUnit));
    }

    private function cleanTitle(string $title): string
    {
        if ($title === '') {
            return '';
        }

        $withoutBackticks = str_replace('`', '', $title);

        return trim((string) preg_replace('/\s+/', ' ', $withoutBackticks));
    }

    private function cleanDescription(string $description): string
    {
        if ($description === '') {
            return '';
        }

        // Hapus tautan rujukan dokumentasi "Pelajari..." / "Learn more..." agar tidak menyisakan kalimat mati tanpa tautan.
        $withoutLearnMoreLinks = (string) preg_replace(
            '/\s*\[(?:Pelajari|Learn\s+more)[^\]]*\]\((?:https?:\/\/[^\s)]+)\)\.?\s*/iu',
            ' ',
            $description
        );

        // Buka tautan Markdown teknis lainnya [teks](url) menjadi teks polos.
        $withoutRemainingLinks = (string) preg_replace(
            '/\[([^\]]+)\]\((?:https?:\/\/[^\s)]+)\)/iu',
            '$1',
            $withoutLearnMoreLinks
        );

        // Bersihkan kalimat mati yang diawali "Pelajari lebih lanjut...", "Pelajari cara...", dsb.
        $withoutDeadSentences = (string) preg_replace(
            '/(?:^|(?<=[.!?])\s+)(?:Pelajari\s+(?:lebih\s+lanjut|selengkapnya|cara|tentang|bagaimana)|Learn\s+more)\b[^.!?]*[.!?]?/iu',
            '',
            $withoutRemainingLinks
        );

        $withoutBackticks = str_replace('`', '', $withoutDeadSentences);
        $normalized = trim((string) preg_replace('/\s+/', ' ', $withoutBackticks));

        if (mb_strlen($normalized) > 260) {
            return rtrim(mb_substr($normalized, 0, 257)).'...';
        }

        return $normalized;
    }
}
