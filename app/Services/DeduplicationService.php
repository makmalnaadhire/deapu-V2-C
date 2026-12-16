<?php

namespace App\Services;

use App\Models\AuditImport;
use App\Models\RawFinding;
use App\Models\UniqueIssue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeduplicationService
{
    public function __construct(
        private readonly SelectorNormalizer $selectorNormalizer
    ) {}

    /**
     * Tentukan apakah temuan mentah masuk ke perhitungan IA (is_counted).
     * True hanya jika level in [A, AA], tipe == pelanggaran, dan kriteria_wcag tidak kosong (PRD 3.7, 1.4, 4.1).
     */
    public static function shouldCount(?string $level, ?string $tipe, ?string $kriteriaWcag): bool
    {
        if ($tipe !== 'pelanggaran') {
            return false;
        }

        if (! in_array($level, ['A', 'AA'], true)) {
            return false;
        }

        return trim((string) $kriteriaWcag) !== '';
    }

    /**
     * Bentuk union set di memori dari daftar temuan (berguna untuk pengujian unit maupun pratinjau).
     *
     * @param  iterable<int, array<string, mixed>>  $findings
     * @return array<string, array{
     *     page_id: int,
     *     kriteria_wcag: string,
     *     selector_norm: string,
     *     terdeteksi_axe: bool,
     *     terdeteksi_wave: bool,
     *     terdeteksi_equal_access: bool,
     *     finding_indices: list<int>
     * }>
     */
    public function buildUnionSet(iterable $findings): array
    {
        $union = [];

        foreach ($findings as $index => $finding) {
            $level = $finding['level'] ?? null;
            $tipe = $finding['tipe'] ?? null;
            $kriteria = isset($finding['kriteria_wcag']) ? trim((string) $finding['kriteria_wcag']) : '';
            $isCounted = array_key_exists('is_counted', $finding)
                ? (bool) $finding['is_counted']
                : self::shouldCount($level, $tipe, $kriteria);

            if (! $isCounted || $kriteria === '') {
                continue;
            }

            $pageId = (int) $finding['page_id'];
            $selectorNorm = isset($finding['selector_norm']) && trim((string) $finding['selector_norm']) !== ''
                ? (string) $finding['selector_norm']
                : $this->selectorNormalizer->normalize((string) ($finding['selector'] ?? ''));

            if ($selectorNorm === '') {
                continue;
            }

            $key = "{$pageId}|{$kriteria}|{$selectorNorm}";

            if (! isset($union[$key])) {
                $union[$key] = [
                    'page_id' => $pageId,
                    'kriteria_wcag' => $kriteria,
                    'selector_norm' => $selectorNorm,
                    'terdeteksi_axe' => false,
                    'terdeteksi_wave' => false,
                    'terdeteksi_equal_access' => false,
                    'finding_indices' => [],
                ];
            }

            $alat = (string) ($finding['alat'] ?? '');
            if ($alat === 'axe') {
                $union[$key]['terdeteksi_axe'] = true;
            } elseif ($alat === 'wave') {
                $union[$key]['terdeteksi_wave'] = true;
            } elseif ($alat === 'equal_access') {
                $union[$key]['terdeteksi_equal_access'] = true;
            }

            $union[$key]['finding_indices'][] = (int) $index;
        }

        return $union;
    }

    /**
     * Sinkronisasi unique_issues untuk seluruh halaman yang terdampak oleh satu AuditImport.
     */
    public function syncForImport(AuditImport $auditImport): int
    {
        $pageIds = $auditImport->rawFindings()
            ->distinct()
            ->pluck('page_id')
            ->all();

        return $this->syncForPages($pageIds);
    }

    /**
     * Sinkronisasi unique_issues lintas 3 alat untuk kumpulan page_id secara transaksional.
     * Mengembalikan total unique_issues aktif pada halaman-halaman tersebut.
     *
     * @param  iterable<int>  $pageIds
     */
    public function syncForPages(iterable $pageIds): int
    {
        $ids = collect($pageIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($ids): int {
            /** @var Collection<int, RawFinding> $rawFindings */
            $rawFindings = RawFinding::query()
                ->whereIn('page_id', $ids)
                ->orderBy('id')
                ->get();

            $findingRows = [];
            foreach ($rawFindings as $index => $finding) {
                $selectorNorm = $finding->selector_norm !== ''
                    ? $finding->selector_norm
                    : $this->selectorNormalizer->normalize($finding->selector);

                $isCounted = self::shouldCount($finding->level, $finding->tipe, $finding->kriteria_wcag);

                if ($finding->selector_norm !== $selectorNorm || $finding->is_counted !== $isCounted) {
                    $finding->update([
                        'selector_norm' => $selectorNorm,
                        'is_counted' => $isCounted,
                    ]);
                }

                if (! $isCounted && $finding->unique_issue_id !== null) {
                    $finding->update(['unique_issue_id' => null]);
                }

                $findingRows[$index] = [
                    'id' => $finding->id,
                    'page_id' => $finding->page_id,
                    'alat' => $finding->alat,
                    'kriteria_wcag' => $finding->kriteria_wcag,
                    'level' => $finding->level,
                    'tipe' => $finding->tipe,
                    'selector' => $finding->selector,
                    'selector_norm' => $selectorNorm,
                    'is_counted' => $isCounted,
                ];
            }

            $unionSet = $this->buildUnionSet($findingRows);
            $activeIssueIds = [];

            foreach ($unionSet as $item) {
                $uniqueIssue = UniqueIssue::query()->updateOrCreate(
                    [
                        'page_id' => $item['page_id'],
                        'kriteria_wcag' => $item['kriteria_wcag'],
                        'selector_norm' => $item['selector_norm'],
                    ],
                    [
                        'terdeteksi_axe' => $item['terdeteksi_axe'],
                        'terdeteksi_wave' => $item['terdeteksi_wave'],
                        'terdeteksi_equal_access' => $item['terdeteksi_equal_access'],
                    ]
                );

                $activeIssueIds[] = $uniqueIssue->id;

                $rawIds = array_map(
                    fn (int $idx) => $findingRows[$idx]['id'],
                    $item['finding_indices']
                );

                RawFinding::query()
                    ->whereIn('id', $rawIds)
                    ->update(['unique_issue_id' => $uniqueIssue->id]);
            }

            // Hapus unique_issues yatim pada halaman yang disinkronisasi jika tidak lagi memiliki raw_findings terhitung
            UniqueIssue::query()
                ->whereIn('page_id', $ids)
                ->when(
                    $activeIssueIds !== [],
                    fn ($query) => $query->whereNotIn('id', $activeIssueIds)
                )
                ->delete();

            return count($activeIssueIds);
        });
    }
}
