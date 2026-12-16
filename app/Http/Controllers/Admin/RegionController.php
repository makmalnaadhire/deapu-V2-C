<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function index(): View
    {
        $regions = Region::query()
            ->withCount(['institutions', 'websites'])
            ->orderBy('kode')
            ->get();

        return view('kelola.wilayah.index', [
            'regions' => $regions,
        ]);
    }

    public function create(): View
    {
        return view('kelola.wilayah.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('regions', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
        ], [], [
            'kode' => 'Kode wilayah',
            'nama' => 'Nama wilayah',
        ]);

        Region::create([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
        ]);

        return redirect()
            ->route('kelola.wilayah.index')
            ->with('status', 'Data wilayah berhasil ditambahkan.');
    }

    public function edit(Region $region): View
    {
        return view('kelola.wilayah.edit', [
            'region' => $region,
        ]);
    }

    public function update(Request $request, Region $region): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('regions', 'kode')->ignore($region->id)],
            'nama' => ['required', 'string', 'max:255'],
        ], [], [
            'kode' => 'Kode wilayah',
            'nama' => 'Nama wilayah',
        ]);

        $region->update([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
        ]);

        return redirect()
            ->route('kelola.wilayah.index')
            ->with('status', 'Data wilayah berhasil diperbarui.');
    }

    public function destroy(Region $region): RedirectResponse
    {
        $nama = $region->nama;
        $region->delete();

        return redirect()
            ->route('kelola.wilayah.index')
            ->with('status', "Wilayah {$nama} berhasil dihapus.");
    }
}
