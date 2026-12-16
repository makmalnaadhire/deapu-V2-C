<?php

namespace App\Http\Controllers;

use App\Models\IndexSnapshot;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    public function index(Request $request): View
    {
        $snapshots = IndexSnapshot::query()->with('pembuat')->latest('id')->get();
        $selectedSnapshotId = $request->filled('snapshot_id') ? $request->integer('snapshot_id') : null;
        $activeSnapshot = $selectedSnapshotId
            ? ($snapshots->firstWhere('id', $selectedSnapshotId) ?? $snapshots->first())
            : $snapshots->first();

        $payload = $activeSnapshot ? $this->reportService->buildReportPayload($activeSnapshot) : null;

        return view('laporan.index', [
            'snapshots' => $snapshots,
            'activeSnapshot' => $activeSnapshot,
            'payload' => $payload,
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $snapshot = $this->resolveSnapshot($request);
        $bytes = $this->reportService->generatePdfBytes($snapshot);
        $fileName = 'laporan-deapu-snapshot-'.$snapshot->id.'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function exportXlsx(Request $request): Response
    {
        $snapshot = $this->resolveSnapshot($request);
        $bytes = $this->reportService->generateXlsxBytes($snapshot);
        $fileName = 'laporan-deapu-snapshot-'.$snapshot->id.'.xlsx';

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function exportCsv(Request $request): Response
    {
        $snapshot = $this->resolveSnapshot($request);
        $csvContent = $this->reportService->generateSummaryCsv($snapshot);
        $fileName = 'laporan-deapu-snapshot-'.$snapshot->id.'.csv';

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    private function resolveSnapshot(Request $request): IndexSnapshot
    {
        if ($request->filled('snapshot_id')) {
            return IndexSnapshot::findOrFail($request->integer('snapshot_id'));
        }

        return IndexSnapshot::latest('id')->firstOrFail();
    }
}
