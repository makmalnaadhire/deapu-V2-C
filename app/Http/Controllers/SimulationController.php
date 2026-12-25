<?php

namespace App\Http\Controllers;

use App\Models\IndexSnapshot;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SimulationController extends Controller
{
    public function index(Request $request): View
    {
        $snapshots = IndexSnapshot::query()->latest('id')->get();
        $selectedSnapshotId = $request->filled('snapshot_id') ? $request->integer('snapshot_id') : null;
        $activeSnapshot = $selectedSnapshotId
            ? ($snapshots->firstWhere('id', $selectedSnapshotId) ?? $snapshots->first())
            : $snapshots->first();

        $portalUtamaData = [];
        $perangkatDaerahCount = 0;

        if ($activeSnapshot) {
            $scores = $activeSnapshot->websiteScores()
                ->hanyaDiperingkat()
                ->with('website.institution.region')
                ->orderBy('peringkat')
                ->get();

            $perangkatDaerahCount = $scores->where('jenis_ipp', 'teknis')->count();

            $portalUtamaData = $scores
                ->where('jenis_ipp', 'penuh')
                ->sortBy('peringkat')
                ->values()
                ->map(fn ($score): array => [
                    'website_id' => $score->website_id,
                    'nama' => $score->website->institution->nama,
                    'wilayah' => $score->website->institution->region->kode,
                    'url' => $score->website->url,
                    'detail_url' => route('situs.show', ['website' => $score->website_id, 'snapshot_id' => $activeSnapshot->id]),
                    'disurvei' => true,
                    'ia' => (float) $score->ia,
                    'ip' => (float) $score->ip,
                    'iu' => (float) ($score->iu ?? 0.0),
                    'ipp_awal' => (float) $score->ipp,
                    'peringkat_awal' => (int) $score->peringkat,
                    'tingkatan_awal' => (int) $score->tingkatan,
                ])
                ->all();
        }

        return view('simulasi.index', [
            'snapshots' => $snapshots,
            'activeSnapshot' => $activeSnapshot,
            'portalUtamaData' => $portalUtamaData,
            'perangkatDaerahCount' => $perangkatDaerahCount,
        ]);
    }
}
