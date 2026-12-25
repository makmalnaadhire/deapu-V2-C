<x-app-layout>
    <x-slot name="title">Kelola Halaman Uji</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">Kelola Halaman Uji (Maksimal 5 per Situs)</h1>
                <p class="mt-1 text-sm text-slate-700">Penambahan bertahap diperbolehkan hingga 5 halaman per situs (1 beranda + 4 layanan).</p>
            </div>
            <a href="{{ route('kelola.halaman.create', array_filter(['website_id' => request('website_id')])) }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-blue-800 rounded-md font-semibold text-sm text-white hover:bg-blue-900">
                Tambah Halaman
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('kelola._tabs')

            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            <section aria-label="Filter halaman berdasarkan situs" class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm">
                <form method="GET" action="{{ route('kelola.halaman.index') }}" class="flex flex-col sm:flex-row gap-4 items-end">
                    <div class="flex-1 w-full">
                        <label for="website_id" class="block text-sm font-semibold text-slate-800">Filter Situs</label>
                        <select id="website_id" name="website_id" class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                            <option value="">Semua Situs</option>
                            @foreach ($websites as $site)
                                <option value="{{ $site->id }}" @selected((string) request('website_id') === (string) $site->id)>
                                    [{{ $site->institution->region->kode }}] {{ $site->url }} ({{ $site->pages_count }}/5 halaman)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm font-semibold rounded-md hover:bg-slate-900">Tampilkan</button>
                        <a href="{{ route('kelola.halaman.index') }}" class="px-4 py-2 border border-slate-400 text-slate-800 text-sm font-semibold rounded-md hover:bg-slate-50">Atur Ulang</a>
                    </div>
                </form>

                @if ($selectedWebsite)
                    @php
                        $lengkap = $selectedWebsite->pages_count === 5 && $selectedWebsite->beranda_count === 1 && $selectedWebsite->layanan_count === 4;
                    @endphp
                    <div class="mt-4 rounded-md border px-4 py-3 text-sm {{ $lengkap ? 'border-emerald-300 bg-emerald-50 text-emerald-900' : 'border-amber-300 bg-amber-50 text-amber-900' }}">
                        <strong>Kelengkapan {{ $selectedWebsite->url }}:</strong>
                        {{ $selectedWebsite->pages_count }}/5 halaman ({{ $selectedWebsite->beranda_count }} beranda, {{ $selectedWebsite->layanan_count }} layanan).
                        {{ $lengkap ? 'Standar 5 halaman terpenuhi.' : 'Belum mencapai 5 halaman; peringatan akan tampil di halaman Snapshot hingga dilengkapi.' }}
                    </div>
                @endif
            </section>

            <section aria-label="Tabel daftar halaman" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-kelola-halaman-index-1">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="tabel-kelola-halaman-index-1" class="sr-only">Daftar halaman sampel uji per situs</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Situs</th>
                                <th scope="col" class="px-4 py-3 text-center font-semibold text-slate-800">Urutan</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Tipe</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">URL Halaman & Normalisasi</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($pages as $page)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 text-slate-900 font-medium">
                                        [{{ $page->website->institution->region->kode }}] {{ $page->website->url }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-bold text-slate-900">{{ $page->urutan }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $page->tipe === 'beranda' ? 'bg-blue-100 text-blue-900' : 'bg-slate-200 text-slate-900' }}">
                                            {{ $page->tipe === 'beranda' ? 'Beranda' : 'Layanan' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-slate-900 break-all">{{ $page->url }}</div>
                                        <div class="text-xs font-mono text-slate-700 mt-0.5 break-all">Norm: {{ $page->url_norm }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('kelola.halaman.edit', $page) }}" aria-label="Ubah halaman {{ $page->url }}" class="px-3 py-1.5 rounded-md border border-slate-400 text-xs font-semibold text-slate-800 hover:bg-slate-100">Ubah</a>
                                            <button type="button"
                                                    aria-label="Hapus halaman {{ $page->url }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-halaman', action: @js(route('kelola.halaman.destroy', $page)), name: @js($page->url) })"
                                                    class="px-3 py-1.5 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-700">Belum ada data halaman.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($pages->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">{{ $pages->links() }}</div>
                @endif
            </section>
        </div>
    </div>

    <x-confirm-delete-modal
        name="confirm-delete-halaman"
        title="Konfirmasi Hapus Halaman"
        warning="Seluruh data audit aksesibilitas dan hasil percobaan Lighthouse untuk halaman ini akan ikut terhapus. Tindakan ini tidak dapat dibatalkan."
    />
</x-app-layout>
