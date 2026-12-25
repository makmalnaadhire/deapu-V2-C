<?php

namespace App\Services;

use App\Models\IndexSnapshot;
use App\Models\Website;
use App\Models\WebsiteScore;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PriorityService
{
    public const TIER_URGENT = 1;

    public const TIER_MEDIUM = 2;

    public const TIER_MAINTENANCE = 3;

    public function __construct(
        private readonly IndexCalculator $indexCalculator
    ) {}

    /**
     * Klasifikasi Tingkatan Prioritas menggunakan metode Tertil terisolasi (PRD Bagian 1.1):
     * - ceil(n/3) teratas = Tingkatan 1 (Sangat Mendesak)
     * - kelompok tengah   = Tingkatan 2 (Menengah)
     * - sisanya           = Tingkatan 3 (Pemeliharaan)
     */
    public function determineTier(int $rank, int $total): int
    {
        if ($total < 1 || $rank < 1 || $rank > $total) {
            throw new InvalidArgumentException("Peringkat ({$rank}) atau total item ({$total}) tidak valid.");
        }

        $tier1Cutoff = (int) ceil($total / 3);
        $tier2Cutoff = (int) ceil((2 * $total) / 3);

        if ($rank <= $tier1Cutoff) {
            return self::TIER_URGENT;
        }

        if ($rank <= $tier2Cutoff) {
            return self::TIER_MEDIUM;
        }

        return self::TIER_MAINTENANCE;
    }

    /**
     * Label Bahasa Indonesia untuk tingkatan prioritas.
     */
    public static function tierLabel(int $tier): string
    {
        return match ($tier) {
            self::TIER_URGENT => 'Sangat Mendesak',
            self::TIER_MEDIUM => 'Menengah',
            self::TIER_MAINTENANCE => 'Pemeliharaan',
            default => 'Tidak Diketahui',
        };
    }

    /**
     * Urutkan satu kelompok situs menurun berdasarkan IPP, tetapkan peringkat (1..n) dan tingkatan Tertil.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public function rankGroup(array $items): array
    {
        if ($items === []) {
            return [];
        }

        usort($items, static function (array $a, array $b): int {
            $diff = ((float) $b['ipp']) <=> ((float) $a['ipp']);
            if ($diff !== 0) {
                return $diff;
            }

            return ((int) ($a['website_id'] ?? 0)) <=> ((int) ($b['website_id'] ?? 0));
        });

        $total = count($items);
        $ranked = [];

        foreach ($items as $index => $item) {
            $rank = $index + 1;
            $tier = $this->determineTier($rank, $total);

            $item['peringkat'] = $rank;
            $item['tingkatan'] = $tier;
            $item['label_tingkatan'] = self::tierLabel($tier);
            $ranked[] = $item;
        }

        return $ranked;
    }

    /**
     * Evaluasi IA, IPP Penuh / IPP Teknis, pisahkan peringkat menjadi 2 kelompok (PRD Bagian 1.2),
     * serta kecualikan situs berstatus gagal_dimuat dari min-max dan peringkat.
     *
     * Situs aktif yang IP-nya null, atau disurvei tetapi IU-nya null, belum punya data lengkap.
     * Situs itu tetap ikut min-max IA (PRD Bagian 4.3: seluruh situs aktif) namun tidak diperingkat,
     * karena data kosong tidak sama dengan skor 0.
     *
     * @param  list<array{
     *     website_id: int,
     *     status?: string,
     *     disurvei: bool,
     *     nilai_akses_mentah: float|int,
     *     ip: float|int|null,
     *     iu?: float|int|null,
     *     url?: string,
     *     nama?: string
     * }>  $siteInputs
     * @return array{
     *     penuh: list<array<string, mixed>>,
     *     teknis: list<array<string, mixed>>,
     *     excluded: list<array<string, mixed>>,
     *     incomplete: list<array<string, mixed>>,
     *     min_x: float,
     *     max_x: float,
     *     warnings: list<string>
     * }
     */
    public function evaluateAndRank(
        array $siteInputs,
        float $wA = 1.0 / 3.0,
        float $wP = 1.0 / 3.0,
        float $wU = 1.0 / 3.0
    ): array {
        $activeSites = [];
        $excludedSites = [];
        $warnings = [];

        foreach ($siteInputs as $site) {
            $status = (string) ($site['status'] ?? 'aktif');
            if ($status !== 'aktif') {
                $excludedSites[] = $site;
                continue;
            }

            $activeSites[] = $site;
        }

        if ($activeSites === []) {
            return [
                'penuh' => [],
                'teknis' => [],
                'excluded' => $excludedSites,
                'incomplete' => [],
                'min_x' => 0.0,
                'max_x' => 0.0,
                'warnings' => $warnings,
            ];
        }

        $rawScores = [];
        foreach ($activeSites as $index => $site) {
            $rawScores[$index] = (float) $site['nilai_akses_mentah'];
        }

        $iaBatch = $this->indexCalculator->calculateIABatch($rawScores);
        if ($iaBatch['warning'] !== null) {
            $warnings[] = $iaBatch['warning'];
        }

        $groupPenuh = [];
        $groupTeknis = [];
        $incompleteSites = [];

        foreach ($activeSites as $index => $site) {
            $ia = $iaBatch['scores'][$index];
            $disurvei = (bool) $site['disurvei'];

            $missing = [];
            if (! isset($site['ip'])) {
                $missing[] = 'IP';
            }
            if ($disurvei && ! isset($site['iu'])) {
                $missing[] = 'IU';
            }
            if ($missing !== []) {
                $warnings[] = $this->siteLabel($site).': Data belum lengkap ('.implode(', ', $missing).'); situs tidak diperingkat.';
                $incompleteSites[] = $site;

                continue;
            }

            $ip = (float) $site['ip'];
            $rawX = (float) $site['nilai_akses_mentah'];

            $evaluated = array_merge($site, [
                'nilai_akses_mentah' => $rawX,
                'ia' => $ia,
                'ip' => $ip,
            ]);

            if ($disurvei) {
                $iu = (float) $site['iu'];
                $evaluated['iu'] = $iu;
                $evaluated['jenis_ipp'] = 'penuh';
                $evaluated['ipp'] = $this->indexCalculator->calculateIPP($ia, $ip, $iu, $wA, $wP, $wU);
                $groupPenuh[] = $evaluated;
            } else {
                $evaluated['iu'] = null;
                $evaluated['jenis_ipp'] = 'teknis';
                $evaluated['ipp'] = $this->indexCalculator->calculateIPPTeknis($ia, $ip);
                $groupTeknis[] = $evaluated;
            }
        }

        return [
            'penuh' => $this->rankGroup($groupPenuh),
            'teknis' => $this->rankGroup($groupTeknis),
            'excluded' => $excludedSites,
            'incomplete' => $incompleteSites,
            'min_x' => $iaBatch['min'],
            'max_x' => $iaBatch['max'],
            'warnings' => $warnings,
        ];
    }

    /**
     * Label situs untuk pesan peringatan: "Nama Instansi (URL)".
     *
     * @param  array<string, mixed>  $site
     */
    private function siteLabel(array $site): string
    {
        $url = (string) ($site['url'] ?? "ID #{$site['website_id']}");

        return isset($site['nama']) ? "{$site['nama']} ({$url})" : $url;
    }

    /**
     * Buat dan simpan snapshot penilaian ke tabel index_snapshots dan website_scores.
     */
    public function createSnapshot(
        string $nama,
        int $userId,
        float $wA = 1.0 / 3.0,
        float $wP = 1.0 / 3.0,
        float $wU = 1.0 / 3.0
    ): IndexSnapshot {
        return DB::transaction(function () use ($nama, $userId, $wA, $wP, $wU): IndexSnapshot {
            $websites = Website::query()
                ->with([
                    'institution',
                    'pages' => fn ($query) => $query->withCount('rawFindings'),
                    'pages.uniqueIssues',
                    'pages.lighthouseRuns',
                    'surveyResponses' => fn ($query) => $query->where('is_valid', true)->with('answers'),
                ])
                ->orderBy('id')
                ->get();

            $warnings = [];
            $siteInputs = [];

            foreach ($websites as $website) {
                if ($website->status !== 'aktif') {
                    $siteInputs[] = [
                        'website_id' => $website->id,
                        'url' => $website->url,
                        'status' => $website->status,
                        'disurvei' => $website->disurvei,
                        'nilai_akses_mentah' => 0.0,
                        'ip' => 0.0,
                        'iu' => null,
                    ];

                    continue;
                }

                $pages = $website->pages;
                $pageCount = $pages->count();

                if ($pageCount < 5) {
                    $warnings[] = "Situs aktif {$website->url} baru memiliki {$pageCount} dari 5 halaman standar evaluasi.";
                }

                if ($pages->sum('raw_findings_count') === 0 && $pages->every(fn ($page): bool => $page->uniqueIssues->isEmpty())) {
                    $warnings[] = "{$website->institution->nama} ({$website->url}): Data belum lengkap; tidak ada temuan audit, pastikan CSV audit sudah diimpor.";
                }

                $issueCounts = [];
                $mobileMedians = [];
                $desktopMedians = [];

                foreach ($pages as $page) {
                    $issueCounts[] = $page->uniqueIssues->count();

                    $mobileScores = $page->lighthouseRuns
                        ->where('perangkat', 'seluler')
                        ->pluck('skor')
                        ->map(static fn ($v): float => (float) $v)
                        ->values()
                        ->all();

                    $desktopScores = $page->lighthouseRuns
                        ->where('perangkat', 'komputer')
                        ->pluck('skor')
                        ->map(static fn ($v): float => (float) $v)
                        ->values()
                        ->all();

                    if ($mobileScores !== []) {
                        if (count($mobileScores) < 3) {
                            $warnings[] = "Halaman {$page->url} memiliki kurang dari 3 percobaan Lighthouse seluler (".count($mobileScores).' percobaan).';
                        }
                        $mobileMedians[] = $this->indexCalculator->calculateMedian($mobileScores);
                    } else {
                        $warnings[] = "Halaman {$page->url} belum memiliki data percobaan Lighthouse seluler.";
                    }

                    if ($desktopScores !== []) {
                        if (count($desktopScores) < 3) {
                            $warnings[] = "Halaman {$page->url} memiliki kurang dari 3 percobaan Lighthouse komputer (".count($desktopScores).' percobaan).';
                        }
                        $desktopMedians[] = $this->indexCalculator->calculateMedian($desktopScores);
                    } else {
                        $warnings[] = "Halaman {$page->url} belum memiliki data percobaan Lighthouse komputer.";
                    }
                }

                $rawAccessibility = $this->indexCalculator->calculateRawAccessibility($issueCounts);

                $sSeluler = $mobileMedians !== [] ? array_sum($mobileMedians) / count($mobileMedians) : null;
                $sKomputer = $desktopMedians !== [] ? array_sum($desktopMedians) / count($desktopMedians) : null;
                $ip = $sSeluler !== null && $sKomputer !== null
                    ? $this->indexCalculator->calculateIP($sSeluler, $sKomputer)
                    : null;

                $iu = null;
                if ($website->disurvei && $website->surveyResponses->isNotEmpty()) {
                    $formattedResponses = [];
                    foreach ($website->surveyResponses as $response) {
                        $susMap = $response->answers
                            ->where('instrumen', 'sus')
                            ->pluck('nilai', 'nomor_butir')
                            ->all();
                        $nielsenList = $response->answers
                            ->where('instrumen', 'nielsen')
                            ->sortBy('nomor_butir')
                            ->pluck('nilai')
                            ->values()
                            ->all();

                        if (count($susMap) === 10 && count($nielsenList) === 18) {
                            $formattedResponses[] = [
                                'sus' => $susMap,
                                'nielsen' => $nielsenList,
                            ];
                        }
                    }

                    if ($formattedResponses !== []) {
                        $iu = $this->indexCalculator->calculateIUFromResponses($formattedResponses);
                    }
                }

                $siteInputs[] = [
                    'website_id' => $website->id,
                    'nama' => $website->institution->nama,
                    'url' => $website->url,
                    'status' => $website->status,
                    'disurvei' => $website->disurvei,
                    'nilai_akses_mentah' => $rawAccessibility,
                    'ip' => $ip,
                    'iu' => $iu,
                ];
            }

            $evaluation = $this->evaluateAndRank($siteInputs, $wA, $wP, $wU);
            $allWarnings = array_values(array_unique(array_merge($warnings, $evaluation['warnings'])));

            $snapshot = IndexSnapshot::query()->create([
                'nama' => $nama,
                'w_a' => $wA,
                'w_p' => $wP,
                'w_u' => $wU,
                'catatan_peringatan' => $allWarnings !== [] ? $allWarnings : null,
                'dibuat_oleh' => $userId,
            ]);

            foreach (array_merge($evaluation['penuh'], $evaluation['teknis']) as $scoredSite) {
                WebsiteScore::query()->create([
                    'snapshot_id' => $snapshot->id,
                    'website_id' => $scoredSite['website_id'],
                    'nilai_akses_mentah' => $scoredSite['nilai_akses_mentah'],
                    'ia' => $scoredSite['ia'],
                    'ip' => $scoredSite['ip'],
                    'iu' => $scoredSite['iu'],
                    'ipp' => $scoredSite['ipp'],
                    'jenis_ipp' => $scoredSite['jenis_ipp'],
                    'peringkat' => $scoredSite['peringkat'],
                    'tingkatan' => $scoredSite['tingkatan'],
                ]);
            }

            return $snapshot->load('websiteScores.website');
        });
    }
}
