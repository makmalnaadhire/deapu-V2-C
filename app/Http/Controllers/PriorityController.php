<?php

namespace App\Http\Controllers;

use App\Models\IndexSnapshot;
use App\Models\Region;
use App\Models\Website;
use App\Support\SnapshotWarningFormatter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PriorityController extends Controller
{
    public function index(Request $request): View
    {
        $snapshots = IndexSnapshot::query()->latest('id')->get();
        $selectedSnapshotId = $request->filled('snapshot_id') ? $request->integer('snapshot_id') : null;
        $activeSnapshot = $selectedSnapshotId
            ? ($snapshots->firstWhere('id', $selectedSnapshotId) ?? $snapshots->first())
            : $snapshots->first();

        $regions = Region::query()->orderBy('kode')->get();
        $filterRegionId = $request->filled('region_id') ? $request->integer('region_id') : null;
        $filterTingkatan = in_array($request->integer('tingkatan'), [1, 2, 3], true)
            ? $request->integer('tingkatan')
            : null;
        $activeTab = $request->string('tab')->toString() === 'perangkat_daerah'
            ? 'perangkat_daerah'
            : 'portal_utama';

        $portalUtamaScores = collect();
        $perangkatDaerahScores = collect();

        if ($activeSnapshot) {
            $allScores = $activeSnapshot->websiteScores()
                ->hanyaDiperingkat()
                ->with('website.institution.region')
                ->orderBy('peringkat')
                ->get()
                ->filter(function ($score) use ($filterRegionId, $filterTingkatan): bool {
                    if ($filterRegionId && $score->website->institution->region_id !== $filterRegionId) {
                        return false;
                    }
                    if ($filterTingkatan && (int) $score->tingkatan !== $filterTingkatan) {
                        return false;
                    }

                    return true;
                });

            // Pemisahan wajib 2 kelompok peringkat (PRD Bagian 1.2)
            $portalUtamaScores = $allScores->where('jenis_ipp', 'penuh')->sortBy('peringkat')->values();
            $perangkatDaerahScores = $allScores->where('jenis_ipp', 'teknis')->sortBy('peringkat')->values();
        }

        $failedWebsites = Website::query()
            ->with('institution.region')
            ->where('status', 'gagal_dimuat')
            ->when($filterRegionId, fn ($q) => $q->whereHas('institution', fn ($iq) => $iq->where('region_id', $filterRegionId)))
            ->orderBy('url')
            ->get();

        return view('prioritas.index', [
            'snapshots' => $snapshots,
            'activeSnapshot' => $activeSnapshot,
            'regions' => $regions,
            'filterRegionId' => $filterRegionId,
            'filterTingkatan' => $filterTingkatan,
            'activeTab' => $activeTab,
            'portalUtamaScores' => $portalUtamaScores,
            'perangkatDaerahScores' => $perangkatDaerahScores,
            'failedWebsites' => $failedWebsites,
            'pesanTidakDiperingkat' => SnapshotWarningFormatter::pesanTidakDiperingkat($activeSnapshot?->catatan_peringatan),
        ]);
    }
}
