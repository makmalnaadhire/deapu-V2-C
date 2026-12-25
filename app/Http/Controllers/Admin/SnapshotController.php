<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IndexSnapshot;
use App\Models\Website;
use App\Services\PriorityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SnapshotController extends Controller
{
    public function __construct(
        private readonly PriorityService $priorityService
    ) {}

    public function index(): View
    {
        $snapshots = IndexSnapshot::query()
            ->with('pembuat')
            ->withCount([
                'websiteScores' => fn ($q) => $q->hanyaDiperingkat(),
                'websiteScores as penuh_count' => fn ($q) => $q->hanyaDiperingkat()->where('jenis_ipp', 'penuh'),
                'websiteScores as teknis_count' => fn ($q) => $q->hanyaDiperingkat()->where('jenis_ipp', 'teknis'),
            ])
            ->latest('id')
            ->get();

        $activeWebsites = Website::query()
            ->where('status', 'aktif')
            ->with('institution.region')
            ->withCount('pages')
            ->orderBy('url')
            ->get();

        $incompleteWebsites = $activeWebsites->filter(fn (Website $w): bool => $w->pages_count < 5)->values();

        $failedWebsites = Website::query()
            ->where('status', 'gagal_dimuat')
            ->with('institution.region')
            ->orderBy('url')
            ->get();

        $latestSnapshot = $snapshots->first();
        $latestPenuh = collect();
        $latestTeknis = collect();

        if ($latestSnapshot) {
            $latestSnapshot->load('websiteScores.website.institution.region');
            $latestPenuh = $latestSnapshot->websiteScores
                ->whereNotNull('peringkat')
                ->where('jenis_ipp', 'penuh')
                ->sortBy('peringkat')
                ->values();
            $latestTeknis = $latestSnapshot->websiteScores
                ->whereNotNull('peringkat')
                ->where('jenis_ipp', 'teknis')
                ->sortBy('peringkat')
                ->values();
        }

        return view('snapshot.index', [
            'snapshots' => $snapshots,
            'activeWebsitesCount' => $activeWebsites->count(),
            'incompleteWebsites' => $incompleteWebsites,
            'failedWebsites' => $failedWebsites,
            'latestSnapshot' => $latestSnapshot,
            'latestPenuh' => $latestPenuh,
            'latestTeknis' => $latestTeknis,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
        ], [], [
            'nama' => 'Nama snapshot',
        ]);

        // Bobot baku setara menggunakan pecahan eksak 1/3 (PRD Bagian 4.3)
        $snapshot = $this->priorityService->createSnapshot(
            trim($validated['nama']),
            (int) $request->user()->id,
            1.0 / 3.0,
            1.0 / 3.0,
            1.0 / 3.0
        );

        $totalScored = $snapshot->websiteScores->count();

        return redirect()
            ->route('snapshot.index')
            ->with('status', "Snapshot \"{$snapshot->nama}\" berhasil dihitung dan disimpan ({$totalScored} situs diperingkat; situs gagal dimuat dan situs berdata belum lengkap dikecualikan).");
    }

    public function destroy(IndexSnapshot $snapshot): RedirectResponse
    {
        $nama = $snapshot->nama;
        $snapshot->delete();

        return redirect()
            ->route('snapshot.index')
            ->with('status', "Snapshot \"{$nama}\" berhasil dihapus.");
    }
}
