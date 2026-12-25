<?php

namespace App\Http\Controllers;

use App\Models\IndexSnapshot;
use App\Models\Region;
use App\Models\Website;
use App\Services\IndexCalculator;
use App\Support\NumberFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly IndexCalculator $indexCalculator
    ) {}

    public function index(Request $request): View
    {
        $snapshots = IndexSnapshot::query()->latest('id')->get();
        $selectedSnapshotId = $request->filled('snapshot_id') ? $request->integer('snapshot_id') : null;
        $activeSnapshot = $selectedSnapshotId
            ? ($snapshots->firstWhere('id', $selectedSnapshotId) ?? $snapshots->first())
            : $snapshots->first();

        $regions = Region::query()->orderBy('kode')->get();
        $filterRegionId = $request->filled('region_id') ? $request->integer('region_id') : null;
        $filterJenis = in_array($request->string('jenis')->toString(), ['portal_utama', 'perangkat_daerah'], true)
            ? $request->string('jenis')->toString()
            : null;
        $filterTingkatan = in_array($request->integer('tingkatan'), [1, 2, 3], true)
            ? $request->integer('tingkatan')
            : null;

        $activeWebsitesCount = Website::where('status', 'aktif')->count();
        $failedWebsites = Website::with('institution.region')
            ->where('status', 'gagal_dimuat')
            ->orderBy('url')
            ->get();

        $scores = collect();
        if ($activeSnapshot) {
            $scores = $activeSnapshot->websiteScores()
                ->hanyaDiperingkat()
                ->with(['website.institution.region', 'website.pages.lighthouseRuns'])
                ->get()
                ->filter(function ($score) use ($filterRegionId, $filterJenis, $filterTingkatan): bool {
                    if ($filterRegionId && $score->website->institution->region_id !== $filterRegionId) {
                        return false;
                    }
                    if ($filterJenis && $score->website->jenis !== $filterJenis) {
                        return false;
                    }
                    if ($filterTingkatan && (int) $score->tingkatan !== $filterTingkatan) {
                        return false;
                    }

                    return true;
                })
                ->sortByDesc('ipp')
                ->values();
        }

        // KPI ringkas (simpan presisi penuh, bulatkan hanya saat tampilan/ekspor)
        $avgIA = $scores->isNotEmpty() ? (float) $scores->avg('ia') : null;
        $avgIP = $scores->isNotEmpty() ? (float) $scores->avg('ip') : null;
        $scoresWithIU = $scores->filter(fn ($s) => $s->iu !== null);
        $avgIU = $scoresWithIU->isNotEmpty() ? (float) $scoresWithIU->avg('iu') : null;

        $tierDistribution = [
            1 => $scores->where('tingkatan', 1)->count(),
            2 => $scores->where('tingkatan', 2)->count(),
            3 => $scores->where('tingkatan', 3)->count(),
        ];

        // Data Grafik 1: Peringkat IPP per kelompok (rumus IPP Penuh dan IPP Teknis tidak boleh dicampur)
        $toIppRows = fn (Collection $rows): array => $rows->map(fn ($score): array => [
            'website_id' => $score->website_id,
            'label' => $score->website->institution->nama,
            'short_label' => '['.$score->website->institution->region->kode.'] '.parse_url($score->website->url, PHP_URL_HOST),
            'wilayah' => $score->website->institution->region->kode,
            'jenis_ipp' => $score->jenis_ipp === 'penuh' ? 'IPP Penuh' : 'IPP Teknis',
            'peringkat' => $score->peringkat,
            'tingkatan' => $score->tingkatan,
            'ipp_raw' => (float) $score->ipp,
            'ipp_rounded' => NumberFormatter::round1((float) $score->ipp),
            'ipp_formatted' => NumberFormatter::format((float) $score->ipp),
        ])->values()->all();
        $ippPenuhChartRows = $toIppRows($scores->where('jenis_ipp', 'penuh'));
        $ippTeknisChartRows = $toIppRows($scores->where('jenis_ipp', 'teknis'));

        // Data Grafik 2: Perbandingan per 4 Wilayah
        $regionComparisonRows = $regions->map(function (Region $region) use ($scores): array {
            $regionScores = $scores->filter(fn ($s) => $s->website->institution->region_id === $region->id);
            $regionWithIU = $regionScores->filter(fn ($s) => $s->iu !== null);

            $ia = $regionScores->isNotEmpty() ? (float) $regionScores->avg('ia') : null;
            $ip = $regionScores->isNotEmpty() ? (float) $regionScores->avg('ip') : null;
            $iu = $regionWithIU->isNotEmpty() ? (float) $regionWithIU->avg('iu') : null;
            $ipp = $regionScores->isNotEmpty() ? (float) $regionScores->avg('ipp') : null;

            return [
                'kode' => $region->kode,
                'nama' => $region->nama,
                'jumlah_situs' => $regionScores->count(),
                'ia_rounded' => $ia !== null ? NumberFormatter::round1($ia) : null,
                'ip_rounded' => $ip !== null ? NumberFormatter::round1($ip) : null,
                'iu_rounded' => $iu !== null ? NumberFormatter::round1($iu) : null,
                'ipp_rounded' => $ipp !== null ? NumberFormatter::round1($ipp) : null,
                'ia_formatted' => NumberFormatter::format($ia),
                'ip_formatted' => NumberFormatter::format($ip),
                'iu_formatted' => NumberFormatter::format($iu),
                'ipp_formatted' => NumberFormatter::format($ipp),
            ];
        })->values()->all();

        // Data Grafik 3: Perbandingan Performa Seluler vs Komputer
        $devicePerformanceRows = $scores->map(function ($score): array {
            $mobileMedians = [];
            $desktopMedians = [];

            foreach ($score->website->pages as $page) {
                $mScores = $page->lighthouseRuns->where('perangkat', 'seluler')->pluck('skor')->all();
                $dScores = $page->lighthouseRuns->where('perangkat', 'komputer')->pluck('skor')->all();

                if ($mScores !== []) {
                    $mobileMedians[] = $this->indexCalculator->calculateMedian($mScores);
                }
                if ($dScores !== []) {
                    $desktopMedians[] = $this->indexCalculator->calculateMedian($dScores);
                }
            }

            $sSeluler = $mobileMedians !== [] ? array_sum($mobileMedians) / count($mobileMedians) : 0.0;
            $sKomputer = $desktopMedians !== [] ? array_sum($desktopMedians) / count($desktopMedians) : 0.0;

            return [
                'label' => $score->website->institution->nama,
                'short_label' => '['.$score->website->institution->region->kode.'] '.parse_url($score->website->url, PHP_URL_HOST),
                'seluler_rounded' => NumberFormatter::round1($sSeluler),
                'komputer_rounded' => NumberFormatter::round1($sKomputer),
                'seluler_formatted' => NumberFormatter::format($sSeluler),
                'komputer_formatted' => NumberFormatter::format($sKomputer),
                'ip_formatted' => NumberFormatter::format((float) $score->ip),
            ];
        })->values()->all();

        return view('dashboard', [
            'snapshots' => $snapshots,
            'activeSnapshot' => $activeSnapshot,
            'regions' => $regions,
            'filterRegionId' => $filterRegionId,
            'filterJenis' => $filterJenis,
            'filterTingkatan' => $filterTingkatan,
            'activeWebsitesCount' => $activeWebsitesCount,
            'failedWebsites' => $failedWebsites,
            'avgIA' => $avgIA,
            'avgIP' => $avgIP,
            'avgIU' => $avgIU,
            'tierDistribution' => $tierDistribution,
            'ippPenuhChartRows' => $ippPenuhChartRows,
            'ippTeknisChartRows' => $ippTeknisChartRows,
            'regionComparisonRows' => $regionComparisonRows,
            'devicePerformanceRows' => $devicePerformanceRows,
        ]);
    }
}
