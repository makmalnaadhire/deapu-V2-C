<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IndexSnapshot;
use App\Models\Region;
use App\Models\SurveyResponse;
use App\Models\Website;
use App\Services\IndexCalculator;
use App\Services\ReportService;
use App\Services\StatisticsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function __construct(
        private readonly StatisticsService $statisticsService,
        private readonly IndexCalculator $indexCalculator,
        private readonly ReportService $reportService
    ) {}

    public function index(Request $request): View
    {
        $snapshots = IndexSnapshot::query()->latest('id')->get();
        $selectedSnapshotId = $request->filled('snapshot_id') ? $request->integer('snapshot_id') : null;
        $activeSnapshot = $selectedSnapshotId
            ? ($snapshots->firstWhere('id', $selectedSnapshotId) ?? $snapshots->first())
            : $snapshots->first();

        // 1. Wilcoxon Bertanda: Median skor Lighthouse Seluler vs Komputer per situs aktif
        $activeSites = Website::query()
            ->where('status', 'aktif')
            ->with(['pages.lighthouseRuns', 'pages.uniqueIssues'])
            ->orderBy('id')
            ->get();

        $mobileSiteMeans = [];
        $desktopSiteMeans = [];
        $axeCounts = [];
        $waveCounts = [];
        $eaCounts = [];

        foreach ($activeSites as $site) {
            $mMedians = [];
            $dMedians = [];
            $axe = 0;
            $wave = 0;
            $ea = 0;

            foreach ($site->pages as $page) {
                $axe += $page->uniqueIssues->where('terdeteksi_axe', true)->count();
                $wave += $page->uniqueIssues->where('terdeteksi_wave', true)->count();
                $ea += $page->uniqueIssues->where('terdeteksi_equal_access', true)->count();

                $mRuns = $page->lighthouseRuns->where('perangkat', 'seluler')->pluck('skor')->all();
                $dRuns = $page->lighthouseRuns->where('perangkat', 'komputer')->pluck('skor')->all();
                if ($mRuns !== []) {
                    $mMedians[] = $this->indexCalculator->calculateMedian($mRuns);
                }
                if ($dRuns !== []) {
                    $dMedians[] = $this->indexCalculator->calculateMedian($dRuns);
                }
            }

            if ($mMedians !== [] && $dMedians !== []) {
                $mobileSiteMeans[] = array_sum($mMedians) / count($mMedians);
                $desktopSiteMeans[] = array_sum($dMedians) / count($dMedians);
            }

            $axeCounts[] = $axe;
            $waveCounts[] = $wave;
            $eaCounts[] = $ea;
        }

        $wilcoxon = $this->statisticsService->wilcoxonSignedRank($mobileSiteMeans, $desktopSiteMeans);

        // 2. Kendall's W: Keselarasan peringkat jumlah temuan antar 3 alat pada situs aktif
        $kendallW = $this->statisticsService->kendallW([$axeCounts, $waveCounts, $eaCounts]);

        // 3. Kruskal-Wallis (antar 4 wilayah) & 4. Spearman (Indeks Teknis vs Usability) berbasis Snapshot Aktif
        $regions = Region::query()->orderBy('kode')->get();
        $kwGroupsIA = [];
        $kwGroupsIP = [];
        $kwGroupsIPP = [];
        foreach ($regions as $reg) {
            $kwGroupsIA[$reg->kode] = [];
            $kwGroupsIP[$reg->kode] = [];
            $kwGroupsIPP[$reg->kode] = [];
        }

        $spearmanIA = [];
        $spearmanIP = [];
        $spearmanTechIPP = [];
        $spearmanIU = [];

        if ($activeSnapshot) {
            $scores = $activeSnapshot->websiteScores()->hanyaDiperingkat()->with('website.institution.region')->get();
            foreach ($scores as $sc) {
                $kode = $sc->website->institution->region->kode;
                $kwGroupsIA[$kode][] = (float) $sc->ia;
                $kwGroupsIP[$kode][] = (float) $sc->ip;
                $kwGroupsIPP[$kode][] = (float) $sc->ipp;

                if ($sc->jenis_ipp === 'penuh' && $sc->iu !== null) {
                    $spearmanIA[] = (float) $sc->ia;
                    $spearmanIP[] = (float) $sc->ip;
                    $spearmanTechIPP[] = $this->indexCalculator->calculateIPPTeknis((float) $sc->ia, (float) $sc->ip);
                    $spearmanIU[] = (float) $sc->iu;
                }
            }
        }

        $kruskalWallis = [
            'ia' => $this->statisticsService->kruskalWallis($kwGroupsIA),
            'ip' => $this->statisticsService->kruskalWallis($kwGroupsIP),
            'ipp' => $this->statisticsService->kruskalWallis($kwGroupsIPP),
        ];

        $spearman = [
            'ia_vs_iu' => $this->statisticsService->spearmanCorrelation($spearmanIA, $spearmanIU),
            'ip_vs_iu' => $this->statisticsService->spearmanCorrelation($spearmanIP, $spearmanIU),
            'ipp_teknis_vs_iu' => $this->statisticsService->spearmanCorrelation($spearmanTechIPP, $spearmanIU),
        ];

        // 5. Uji Reliabilitas Alfa Cronbach (>= 0,70) & Korelasi Butir-Total (Nielsen 18 butir & SUS 10 butir searah)
        $validResponses = SurveyResponse::query()
            ->where('is_valid', true)
            ->with('answers')
            ->orderBy('id')
            ->get();

        $nielsenMatrix = [];
        $susAlignedMatrix = [];

        foreach ($validResponses as $resp) {
            $nMap = $resp->answers->where('instrumen', 'nielsen')->pluck('nilai', 'nomor_butir')->all();
            $sMap = $resp->answers->where('instrumen', 'sus')->pluck('nilai', 'nomor_butir')->all();

            if (count($nMap) === 18) {
                $nRow = [];
                for ($i = 1; $i <= 18; $i++) {
                    $nRow[] = (int) $nMap[$i];
                }
                $nielsenMatrix[] = $nRow;
            }

            if (count($sMap) === 10) {
                $sRow = [];
                for ($i = 1; $i <= 10; $i++) {
                    $sRow[] = (int) $sMap[$i];
                }
                $susAlignedMatrix[] = $this->statisticsService->alignSusDirection($sRow);
            }
        }

        $reliabilityNielsen = $this->statisticsService->reliabilityAndItemTotal($nielsenMatrix);
        $reliabilitySus = $this->statisticsService->reliabilityAndItemTotal($susAlignedMatrix);

        return view('statistik.index', [
            'snapshots' => $snapshots,
            'activeSnapshot' => $activeSnapshot,
            'wilcoxon' => $wilcoxon,
            'kendallW' => $kendallW,
            'kruskalWallis' => $kruskalWallis,
            'spearman' => $spearman,
            'reliabilityNielsen' => $reliabilityNielsen,
            'reliabilitySus' => $reliabilitySus,
        ]);
    }

    public function exportSpss(Request $request): Response
    {
        $type = $request->string('jenis')->toString() === 'survei' ? 'survei' : 'situs';
        $snapshotId = $request->filled('snapshot_id') ? $request->integer('snapshot_id') : null;
        $snapshot = $snapshotId
            ? IndexSnapshot::find($snapshotId)
            : IndexSnapshot::latest('id')->first();

        $csvContent = $this->reportService->generateSpssCsv($snapshot, $type);
        $fileName = "deapu_dataset_spss_jasp_{$type}_".now()->format('Ymd_His').'.csv';

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
