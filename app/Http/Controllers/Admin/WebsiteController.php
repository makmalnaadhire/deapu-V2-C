<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\Region;
use App\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    public function index(Request $request): View
    {
        $query = Website::query()
            ->with('institution.region')
            ->withCount([
                'pages',
                'pages as beranda_count' => fn ($q) => $q->where('tipe', 'beranda'),
                'pages as layanan_count' => fn ($q) => $q->where('tipe', 'layanan'),
                'surveyResponses as valid_survey_count' => fn ($q) => $q->where('is_valid', true),
            ])
            ->orderBy('jenis')
            ->orderBy('id');

        if ($request->filled('region_id')) {
            $regionId = $request->integer('region_id');
            $query->whereHas('institution', fn ($q) => $q->where('region_id', $regionId));
        }

        if ($request->filled('jenis') && in_array($request->string('jenis')->toString(), ['portal_utama', 'perangkat_daerah'], true)) {
            $query->where('jenis', $request->string('jenis')->toString());
        }

        if ($request->filled('status') && in_array($request->string('status')->toString(), ['aktif', 'gagal_dimuat'], true)) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('cari')) {
            $keyword = $request->string('cari')->trim()->toString();
            $query->where(function ($sub) use ($keyword) {
                $sub->where('url', 'like', "%{$keyword}%")
                    ->orWhereHas('institution', fn ($iq) => $iq->where('nama', 'like', "%{$keyword}%"));
            });
        }

        return view('kelola.situs.index', [
            'websites' => $query->paginate(15)->withQueryString(),
            'regions' => Region::orderBy('kode')->get(),
        ]);
    }

    public function create(): View
    {
        return view('kelola.situs.create', [
            'institutions' => Institution::with('region')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'url' => ['required', 'url', 'max:255'],
            'jenis' => ['required', Rule::in(['portal_utama', 'perangkat_daerah'])],
            'disurvei' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(['aktif', 'gagal_dimuat'])],
            'alasan_status' => ['nullable', 'required_if:status,gagal_dimuat', 'string', 'max:1000'],
            'tanggal_cek' => ['nullable', 'date'],
        ], [
            'alasan_status.required_if' => 'Alasan status wajib diisi jika situs berstatus gagal dimuat.',
        ], [
            'institution_id' => 'Instansi',
            'url' => 'URL situs',
            'jenis' => 'Jenis situs',
            'disurvei' => 'Status survei',
            'status' => 'Status situs',
            'alasan_status' => 'Alasan status',
            'tanggal_cek' => 'Tanggal cek',
        ]);

        $disurvei = $request->boolean('disurvei');

        Website::create([
            'institution_id' => $validated['institution_id'],
            'url' => rtrim(trim($validated['url']), '/'),
            'jenis' => $validated['jenis'],
            'disurvei' => $disurvei,
            'survey_token' => $disurvei ? $this->createUniqueToken() : null,
            'status' => $validated['status'],
            'alasan_status' => $validated['status'] === 'gagal_dimuat' ? $validated['alasan_status'] : null,
            'tanggal_cek' => $validated['tanggal_cek'] ?? now()->toDateString(),
        ]);

        return redirect()
            ->route('kelola.situs.index')
            ->with('status', 'Data situs berhasil ditambahkan.');
    }

    public function edit(Website $website): View
    {
        return view('kelola.situs.edit', [
            'website' => $website,
            'institutions' => Institution::with('region')->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Website $website): RedirectResponse
    {
        $validated = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'url' => ['required', 'url', 'max:255'],
            'jenis' => ['required', Rule::in(['portal_utama', 'perangkat_daerah'])],
            'disurvei' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(['aktif', 'gagal_dimuat'])],
            'alasan_status' => ['nullable', 'required_if:status,gagal_dimuat', 'string', 'max:1000'],
            'tanggal_cek' => ['nullable', 'date'],
        ], [
            'alasan_status.required_if' => 'Alasan status wajib diisi jika situs berstatus gagal dimuat.',
        ], [
            'institution_id' => 'Instansi',
            'url' => 'URL situs',
            'jenis' => 'Jenis situs',
            'disurvei' => 'Status survei',
            'status' => 'Status situs',
            'alasan_status' => 'Alasan status',
            'tanggal_cek' => 'Tanggal cek',
        ]);

        $disurvei = $request->boolean('disurvei');
        $surveyToken = $disurvei
            ? ($website->survey_token ?: $this->createUniqueToken())
            : null;

        $website->update([
            'institution_id' => $validated['institution_id'],
            'url' => rtrim(trim($validated['url']), '/'),
            'jenis' => $validated['jenis'],
            'disurvei' => $disurvei,
            'survey_token' => $surveyToken,
            'status' => $validated['status'],
            'alasan_status' => $validated['status'] === 'gagal_dimuat' ? $validated['alasan_status'] : null,
            'tanggal_cek' => $validated['tanggal_cek'] ?? $website->tanggal_cek,
        ]);

        return redirect()
            ->route('kelola.situs.index')
            ->with('status', 'Data situs berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, Website $website): RedirectResponse
    {
        $targetStatus = $request->input('status', $website->status === 'aktif' ? 'gagal_dimuat' : 'aktif');

        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(['aktif', 'gagal_dimuat'])],
            'alasan_status' => [
                Rule::requiredIf($targetStatus === 'gagal_dimuat'),
                'nullable',
                'string',
                'max:1000',
            ],
            'tanggal_cek' => ['nullable', 'date'],
        ], [
            'alasan_status.required' => 'Alasan wajib diisi ketika menandai situs sebagai gagal dimuat.',
        ], [
            'status' => 'Status situs',
            'alasan_status' => 'Alasan status',
            'tanggal_cek' => 'Tanggal cek',
        ]);

        $website->update([
            'status' => $targetStatus,
            'alasan_status' => $targetStatus === 'gagal_dimuat' ? trim((string) $validated['alasan_status']) : null,
            'tanggal_cek' => $validated['tanggal_cek'] ?? now()->toDateString(),
        ]);

        $label = $targetStatus === 'aktif' ? 'Aktif' : 'Gagal Dimuat';

        return redirect()
            ->route('kelola.situs.index')
            ->with('status', "Status situs {$website->url} berhasil diubah menjadi {$label}.");
    }

    public function generateToken(Website $website): RedirectResponse
    {
        if (! $website->disurvei) {
            return redirect()
                ->route('kelola.situs.index')
                ->withErrors([
                    'situs' => 'Token survei hanya dapat dibuat untuk situs dengan status disurvei (Portal Utama).',
                ]);
        }

        $website->update([
            'survey_token' => $this->createUniqueToken(),
        ]);

        return redirect()
            ->route('kelola.situs.index')
            ->with('status', "Token survei baru berhasil dibuat untuk {$website->url}.");
    }

    public function destroy(Website $website): RedirectResponse
    {
        $url = $website->url;
        $website->delete();

        return redirect()
            ->route('kelola.situs.index')
            ->with('status', "Situs {$url} berhasil dihapus.");
    }

    private function createUniqueToken(): string
    {
        do {
            $token = Str::lower(Str::random(32));
        } while (Website::where('survey_token', $token)->exists());

        return $token;
    }
}
