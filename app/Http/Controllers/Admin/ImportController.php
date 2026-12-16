<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditImport;
use App\Models\LighthouseRun;
use App\Models\SurveyResponse;
use App\Services\ImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImportController extends Controller
{
    private const ALLOWED_TYPES = ['audit', 'lighthouse', 'survei'];

    public function __construct(
        private readonly ImportService $importService
    ) {}

    public function show(Request $request, string $jenis): View
    {
        $this->ensureValidType($jenis);

        $preview = null;
        $previewToken = $request->session()->get("import_preview.{$jenis}.token");
        $previewMeta = $previewToken ? $request->session()->get("import_preview.{$jenis}") : null;

        if ($previewMeta && Storage::disk('local')->exists($previewMeta['path'])) {
            $fullPath = Storage::disk('local')->path($previewMeta['path']);
            $preview = $this->runPreview($jenis, $fullPath, $previewMeta['file_name']);
        }

        return view('impor.show', [
            'jenis' => $jenis,
            'meta' => $this->typeMeta($jenis),
            'preview' => $preview,
            'previewToken' => $preview ? $previewToken : null,
            'recentAuditImports' => $jenis === 'audit'
                ? AuditImport::with('user')->latest()->limit(10)->get()
                : collect(),
            'lighthouseTotalRuns' => $jenis === 'lighthouse' ? LighthouseRun::count() : 0,
            'surveyStats' => $jenis === 'survei' ? [
                'valid' => SurveyResponse::where('is_valid', true)->count(),
                'tidak_valid' => SurveyResponse::where('is_valid', false)->count(),
            ] : null,
        ]);
    }

    public function downloadTemplate(string $jenis): BinaryFileResponse
    {
        $this->ensureValidType($jenis);

        $fileMap = [
            'audit' => 'audit_template.csv',
            'lighthouse' => 'lighthouse_template.csv',
            'survei' => 'survey_template.csv',
        ];

        $fileName = $fileMap[$jenis];
        $path = resource_path("templates/{$fileName}");

        abort_unless(is_file($path), 404, 'Templat CSV tidak ditemukan.');

        return response()->download($path, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function preview(Request $request, string $jenis): RedirectResponse
    {
        $this->ensureValidType($jenis);

        $request->validate([
            'berkas_csv' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ], [
            'berkas_csv.required' => 'Silakan pilih berkas CSV terlebih dahulu.',
            'berkas_csv.mimes' => 'Berkas wajib berformat CSV (.csv).',
            'berkas_csv.max' => 'Ukuran berkas maksimal 10 MB.',
        ], [
            'berkas_csv' => 'Berkas CSV',
        ]);

        // Bersihkan pratinjau lama untuk jenis ini bila ada
        $this->clearPreviewSession($request, $jenis);

        $uploadedFile = $request->file('berkas_csv');
        $originalName = $uploadedFile->getClientOriginalName();
        $token = Str::lower(Str::random(32));
        $storedPath = "import_previews/{$jenis}_{$token}.csv";

        Storage::disk('local')->put($storedPath, (string) file_get_contents($uploadedFile->getRealPath()));

        $fullPath = Storage::disk('local')->path($storedPath);
        $previewData = $this->runPreview($jenis, $fullPath, $originalName);

        if ($previewData['header_error'] !== null) {
            Storage::disk('local')->delete($storedPath);

            return redirect()
                ->route('impor.show', ['jenis' => $jenis])
                ->withErrors(['berkas_csv' => $previewData['header_error']]);
        }

        $request->session()->put("import_preview.{$jenis}", [
            'token' => $token,
            'path' => $storedPath,
            'file_name' => $originalName,
        ]);

        return redirect()
            ->route('impor.show', ['jenis' => $jenis])
            ->with('preview_ready', 'Pratinjau berkas berhasil dibuat. Periksa ringkasan valid dan ditolak sebelum menyimpan.');
    }

    public function commit(Request $request, string $jenis): RedirectResponse
    {
        $this->ensureValidType($jenis);

        $previewMeta = $request->session()->get("import_preview.{$jenis}");
        $submittedToken = (string) $request->input('preview_token', '');

        if (! $previewMeta || $submittedToken === '' || ! hash_equals((string) $previewMeta['token'], $submittedToken)) {
            return redirect()
                ->route('impor.show', ['jenis' => $jenis])
                ->withErrors(['berkas_csv' => 'Sesi pratinjau impor tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang berkas CSV.']);
        }

        if (! Storage::disk('local')->exists($previewMeta['path'])) {
            $this->clearPreviewSession($request, $jenis);

            return redirect()
                ->route('impor.show', ['jenis' => $jenis])
                ->withErrors(['berkas_csv' => 'Berkas pratinjau sementara tidak ditemukan. Silakan unggah ulang berkas CSV.']);
        }

        $fullPath = Storage::disk('local')->path($previewMeta['path']);
        $fileName = (string) $previewMeta['file_name'];

        $result = match ($jenis) {
            'audit' => $this->importService->commitAudit($fullPath, $fileName, (int) $request->user()->id),
            'lighthouse' => $this->importService->commitLighthouse($fullPath, $fileName),
            'survei' => $this->importService->commitSurvey($fullPath, $fileName),
        };

        $this->clearPreviewSession($request, $jenis);

        $statusMessage = match ($jenis) {
            'audit' => "Impor audit selesai: {$result['jumlah_valid']} baris valid disimpan, {$result['jumlah_ditolak']} baris ditolak, dan {$result['unique_issues_count']} masalah unik terbentuk setelah deduplikasi.",
            'lighthouse' => "Impor Lighthouse selesai: {$result['jumlah_valid']} baris valid disimpan dan {$result['jumlah_ditolak']} baris ditolak.",
            'survei' => "Impor survei selesai: {$result['jumlah_valid']} responden valid disimpan dan {$result['jumlah_ditolak']} baris ditolak dari kalkulasi IU.",
        };

        return redirect()
            ->route('impor.show', ['jenis' => $jenis])
            ->with('status', $statusMessage)
            ->with('import_warnings', $result['warnings'] ?? []);
    }

    public function cancelPreview(Request $request, string $jenis): RedirectResponse
    {
        $this->ensureValidType($jenis);
        $this->clearPreviewSession($request, $jenis);

        return redirect()
            ->route('impor.show', ['jenis' => $jenis])
            ->with('status', 'Pratinjau impor dibatalkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function runPreview(string $jenis, string $fullPath, string $fileName): array
    {
        return match ($jenis) {
            'audit' => $this->importService->previewAudit($fullPath, $fileName),
            'lighthouse' => $this->importService->previewLighthouse($fullPath, $fileName),
            'survei' => $this->importService->previewSurvey($fullPath, $fileName),
        };
    }

    private function clearPreviewSession(Request $request, string $jenis): void
    {
        $existing = $request->session()->pull("import_preview.{$jenis}");
        if (is_array($existing) && ! empty($existing['path'])) {
            Storage::disk('local')->delete((string) $existing['path']);
        }
    }

    private function ensureValidType(string $jenis): void
    {
        abort_unless(in_array($jenis, self::ALLOWED_TYPES, true), 404);
    }

    /**
     * @return array{judul: string, deskripsi: string, header: list<string>}
     */
    private function typeMeta(string $jenis): array
    {
        return match ($jenis) {
            'audit' => [
                'judul' => 'Impor Audit Aksesibilitas (axe, WAVE, Equal Access)',
                'deskripsi' => 'Unggah berkas CSV sesuai templat baku. Deduplikasi lintas 3 alat akan dijalankan otomatis setelah Anda menekan Simpan Data Valid.',
                'header' => ImportService::AUDIT_HEADERS,
            ],
            'lighthouse' => [
                'judul' => 'Impor Performa Lighthouse',
                'deskripsi' => 'Unggah berkas CSV hasil pengujian Lighthouse (seluler & komputer, percobaan 1–3). Peringatan tampil otomatis jika percobaan per halaman < 3.',
                'header' => ImportService::LIGHTHOUSE_HEADERS,
            ],
            'survei' => [
                'judul' => 'Impor Survei Usability (Nielsen & SUS)',
                'deskripsi' => 'Unggah berkas CSV responden eksternal (misal Google Forms). Baris dengan butir kosong atau di luar rentang 1–5 otomatis ditandai tidak valid dan dikeluarkan dari kalkulasi IU.',
                'header' => ImportService::SURVEY_HEADERS,
            ],
        };
    }
}
