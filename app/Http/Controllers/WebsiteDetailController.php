<?php

namespace App\Http\Controllers;

use App\Models\IndexSnapshot;
use App\Models\Website;
use App\Services\IndexCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebsiteDetailController extends Controller
{
    public function __construct(
        private readonly IndexCalculator $indexCalculator
    ) {}

    public function show(Request $request, Website $website): View
    {
        $website->load([
            'institution.region',
            'pages' => fn ($q) => $q->orderBy('urutan')->with([
                'uniqueIssues' => fn ($uq) => $uq->orderBy('kriteria_wcag')->orderBy('id')->with('manualVerifications'),
                'rawFindings' => fn ($rq) => $rq->where('tipe', 'perlu_tinjau'),
                'lighthouseRuns' => fn ($lq) => $lq->orderBy('perangkat')->orderBy('percobaan'),
            ]),
        ]);

        $snapshots = IndexSnapshot::query()->latest('id')->get();
        $selectedSnapshotId = $request->filled('snapshot_id') ? $request->integer('snapshot_id') : null;
        $activeSnapshot = $selectedSnapshotId
            ? ($snapshots->firstWhere('id', $selectedSnapshotId) ?? $snapshots->first())
            : $snapshots->first();

        $score = $activeSnapshot
            ? $activeSnapshot->websiteScores()->where('website_id', $website->id)->first()
            : null;

        $validSurveyCount = $website->surveyResponses()->where('is_valid', true)->count();
        $invalidSurveyCount = $website->surveyResponses()->where('is_valid', false)->count();

        // Hitung ringkasan median metrik Lighthouse per halaman dan perangkat (seluler / komputer)
        $lighthouseByPage = [];
        foreach ($website->pages as $page) {
            foreach (['seluler', 'komputer'] as $device) {
                $runs = $page->lighthouseRuns->where('perangkat', $device)->values();
                if ($runs->isEmpty()) {
                    $lighthouseByPage[$page->id][$device] = null;

                    continue;
                }

                $lcpMedian = $this->indexCalculator->calculateMedian($runs->pluck('lcp_s')->all());

                $lighthouseByPage[$page->id][$device] = [
                    'count' => $runs->count(),
                    'skor' => $this->indexCalculator->calculateMedian($runs->pluck('skor')->all()),
                    'fcp_s' => $this->indexCalculator->calculateMedian($runs->pluck('fcp_s')->all()),
                    'lcp_s' => $lcpMedian,
                    'lcp_baik' => $lcpMedian <= 2.5,
                    'tbt_ms' => $this->indexCalculator->calculateMedian($runs->pluck('tbt_ms')->all()),
                    'cls' => $this->indexCalculator->calculateMedian($runs->pluck('cls')->all()),
                    'versi' => $runs->last()->versi,
                    'tanggal_uji' => $runs->last()->tanggal_uji,
                ];
            }
        }

        return view('situs.show', [
            'website' => $website,
            'snapshots' => $snapshots,
            'activeSnapshot' => $activeSnapshot,
            'score' => $score,
            'validSurveyCount' => $validSurveyCount,
            'invalidSurveyCount' => $invalidSurveyCount,
            'lighthouseByPage' => $lighthouseByPage,
        ]);
    }
}
