<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Website;
use App\Services\UrlNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private readonly UrlNormalizer $urlNormalizer
    ) {}

    public function index(Request $request): View
    {
        $selectedWebsiteId = $request->filled('website_id') ? $request->integer('website_id') : null;

        $query = Page::query()
            ->with('website.institution.region')
            ->orderBy('website_id')
            ->orderBy('urutan');

        if ($selectedWebsiteId !== null) {
            $query->where('website_id', $selectedWebsiteId);
        }

        $websites = Website::query()
            ->with('institution.region')
            ->withCount([
                'pages',
                'pages as beranda_count' => fn ($q) => $q->where('tipe', 'beranda'),
                'pages as layanan_count' => fn ($q) => $q->where('tipe', 'layanan'),
            ])
            ->orderBy('url')
            ->get();

        return view('kelola.halaman.index', [
            'pages' => $query->paginate(20)->withQueryString(),
            'websites' => $websites,
            'selectedWebsite' => $selectedWebsiteId ? $websites->firstWhere('id', $selectedWebsiteId) : null,
        ]);
    }

    public function create(Request $request): View
    {
        $websites = Website::with('institution.region')
            ->withCount('pages')
            ->orderBy('url')
            ->get();

        return view('kelola.halaman.create', [
            'websites' => $websites,
            'defaultWebsiteId' => $request->integer('website_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $websiteId = $request->integer('website_id');

        $validated = $request->validate([
            'website_id' => ['required', 'exists:websites,id'],
            'url' => ['required', 'url', 'max:255'],
            'tipe' => ['required', Rule::in(['beranda', 'layanan'])],
            'urutan' => [
                'required',
                'integer',
                'between:1,5',
                Rule::unique('pages', 'urutan')->where(fn ($q) => $q->where('website_id', $websiteId)),
            ],
        ], [
            'urutan.unique' => 'Urutan halaman tersebut sudah dipakai pada situs ini.',
        ], [
            'website_id' => 'Situs',
            'url' => 'URL halaman',
            'tipe' => 'Tipe halaman',
            'urutan' => 'Urutan halaman',
        ]);

        $existingCount = Page::where('website_id', $websiteId)->count();
        if ($existingCount >= 5) {
            return back()
                ->withInput()
                ->withErrors(['website_id' => 'Setiap situs maksimal memiliki 5 halaman (1 beranda dan 4 layanan).']);
        }

        if ($validated['tipe'] === 'beranda' && Page::where('website_id', $websiteId)->where('tipe', 'beranda')->exists()) {
            return back()
                ->withInput()
                ->withErrors(['tipe' => 'Situs ini sudah memiliki 1 halaman bertipe beranda.']);
        }

        if ($validated['tipe'] === 'layanan' && Page::where('website_id', $websiteId)->where('tipe', 'layanan')->count() >= 4) {
            return back()
                ->withInput()
                ->withErrors(['tipe' => 'Situs ini sudah memiliki 4 halaman bertipe layanan (maksimal 4).']);
        }

        Page::create([
            'website_id' => $websiteId,
            'url' => trim($validated['url']),
            'url_norm' => $this->urlNormalizer->normalize($validated['url']),
            'tipe' => $validated['tipe'],
            'urutan' => (int) $validated['urutan'],
        ]);

        return redirect()
            ->route('kelola.halaman.index', ['website_id' => $websiteId])
            ->with('status', 'Data halaman berhasil ditambahkan.');
    }

    public function edit(Page $page): View
    {
        return view('kelola.halaman.edit', [
            'page' => $page,
            'websites' => Website::with('institution.region')->orderBy('url')->get(),
        ]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $websiteId = $request->integer('website_id');

        $validated = $request->validate([
            'website_id' => ['required', 'exists:websites,id'],
            'url' => ['required', 'url', 'max:255'],
            'tipe' => ['required', Rule::in(['beranda', 'layanan'])],
            'urutan' => [
                'required',
                'integer',
                'between:1,5',
                Rule::unique('pages', 'urutan')
                    ->where(fn ($q) => $q->where('website_id', $websiteId))
                    ->ignore($page->id),
            ],
        ], [
            'urutan.unique' => 'Urutan halaman tersebut sudah dipakai pada situs ini.',
        ], [
            'website_id' => 'Situs',
            'url' => 'URL halaman',
            'tipe' => 'Tipe halaman',
            'urutan' => 'Urutan halaman',
        ]);

        $otherCount = Page::where('website_id', $websiteId)->where('id', '!=', $page->id)->count();
        if ($otherCount >= 5) {
            return back()
                ->withInput()
                ->withErrors(['website_id' => 'Setiap situs maksimal memiliki 5 halaman (1 beranda dan 4 layanan).']);
        }

        if ($validated['tipe'] === 'beranda' && Page::where('website_id', $websiteId)->where('id', '!=', $page->id)->where('tipe', 'beranda')->exists()) {
            return back()
                ->withInput()
                ->withErrors(['tipe' => 'Situs ini sudah memiliki 1 halaman bertipe beranda.']);
        }

        if ($validated['tipe'] === 'layanan' && Page::where('website_id', $websiteId)->where('id', '!=', $page->id)->where('tipe', 'layanan')->count() >= 4) {
            return back()
                ->withInput()
                ->withErrors(['tipe' => 'Situs ini sudah memiliki 4 halaman bertipe layanan (maksimal 4).']);
        }

        $page->update([
            'website_id' => $websiteId,
            'url' => trim($validated['url']),
            'url_norm' => $this->urlNormalizer->normalize($validated['url']),
            'tipe' => $validated['tipe'],
            'urutan' => (int) $validated['urutan'],
        ]);

        return redirect()
            ->route('kelola.halaman.index', ['website_id' => $websiteId])
            ->with('status', 'Data halaman berhasil diperbarui.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $websiteId = $page->website_id;
        $page->delete();

        return redirect()
            ->route('kelola.halaman.index', ['website_id' => $websiteId])
            ->with('status', 'Data halaman berhasil dihapus.');
    }
}
