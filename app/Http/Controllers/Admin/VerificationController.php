<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManualVerification;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function __construct(
        private readonly VerificationService $verificationService
    ) {}

    public function index(Request $request): View
    {
        $query = ManualVerification::query()
            ->with(['uniqueIssue.page.website.institution.region', 'user'])
            ->orderBy('alat_sampel')
            ->orderBy('id');

        if ($request->filled('alat') && in_array($request->string('alat')->toString(), VerificationService::TOOLS, true)) {
            $query->where('alat_sampel', $request->string('alat')->toString());
        }

        if ($request->filled('hasil') && in_array($request->string('hasil')->toString(), ['menunggu', 'benar_masalah', 'positif_palsu'], true)) {
            $query->where('hasil', $request->string('hasil')->toString());
        }

        $summary = $this->verificationService->getSummaryMetrics();

        return view('verifikasi.index', [
            'verifications' => $query->paginate(20)->withQueryString(),
            'summary' => $summary,
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'seed' => ['nullable', 'integer', 'min:1', 'max:2000000000'],
        ], [], [
            'seed' => 'Angka seed',
        ]);

        $seed = isset($validated['seed']) && $validated['seed'] !== null && $validated['seed'] !== ''
            ? (int) $validated['seed']
            : null;

        $result = $this->verificationService->generateSamples($seed);

        return redirect()
            ->route('verifikasi.index')
            ->with('status', "Sampel verifikasi ±10% berhasil dibangkitkan dengan seed {$result['seed']} (total {$result['total_sampel']} item sampel).");
    }

    public function update(Request $request, ManualVerification $verification): RedirectResponse
    {
        $validated = $request->validate([
            'hasil' => ['required', Rule::in(['menunggu', 'benar_masalah', 'positif_palsu'])],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'hasil' => 'Hasil verifikasi',
            'catatan' => 'Catatan verifikasi',
        ]);

        $this->verificationService->recordVerification(
            $verification,
            $validated['hasil'],
            $validated['catatan'] ?? null,
            (int) $request->user()->id
        );

        return back()->with('status', "Hasil verifikasi sampel #{$verification->id} berhasil disimpan.");
    }
}
