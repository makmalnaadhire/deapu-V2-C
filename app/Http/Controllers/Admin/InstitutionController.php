<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InstitutionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Institution::query()
            ->with('region')
            ->withCount('websites')
            ->orderBy('region_id')
            ->orderBy('jenis')
            ->orderBy('nama');

        if ($request->filled('region_id')) {
            $query->where('region_id', $request->integer('region_id'));
        }

        if ($request->filled('jenis') && in_array($request->string('jenis')->toString(), ['pemda', 'perangkat_daerah'], true)) {
            $query->where('jenis', $request->string('jenis')->toString());
        }

        if ($request->filled('cari')) {
            $keyword = $request->string('cari')->trim()->toString();
            $query->where('nama', 'like', "%{$keyword}%");
        }

        return view('kelola.instansi.index', [
            'institutions' => $query->paginate(15)->withQueryString(),
            'regions' => Region::orderBy('kode')->get(),
        ]);
    }

    public function create(): View
    {
        return view('kelola.instansi.create', [
            'regions' => Region::orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'region_id' => ['required', 'exists:regions,id'],
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(['pemda', 'perangkat_daerah'])],
        ], [], [
            'region_id' => 'Wilayah',
            'nama' => 'Nama instansi',
            'jenis' => 'Jenis instansi',
        ]);

        Institution::create($validated);

        return redirect()
            ->route('kelola.instansi.index')
            ->with('status', 'Data instansi berhasil ditambahkan.');
    }

    public function edit(Institution $institution): View
    {
        return view('kelola.instansi.edit', [
            'institution' => $institution,
            'regions' => Region::orderBy('kode')->get(),
        ]);
    }

    public function update(Request $request, Institution $institution): RedirectResponse
    {
        $validated = $request->validate([
            'region_id' => ['required', 'exists:regions,id'],
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(['pemda', 'perangkat_daerah'])],
        ], [], [
            'region_id' => 'Wilayah',
            'nama' => 'Nama instansi',
            'jenis' => 'Jenis instansi',
        ]);

        $institution->update($validated);

        return redirect()
            ->route('kelola.instansi.index')
            ->with('status', 'Data instansi berhasil diperbarui.');
    }

    public function destroy(Institution $institution): RedirectResponse
    {
        $nama = $institution->nama;
        $institution->delete();

        return redirect()
            ->route('kelola.instansi.index')
            ->with('status', "Instansi {$nama} berhasil dihapus.");
    }
}
