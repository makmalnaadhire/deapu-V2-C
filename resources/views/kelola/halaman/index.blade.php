<x-app-layout>
    <x-slot name="title">Kelola Halaman Uji</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Kelola Halaman Uji (Maksimal 5 per Situs)</h1>
                <p class="mt-1 text-sm text-mid-gray">Penambahan bertahap diperbolehkan hingga 5 halaman per situs (1 beranda + 4 layanan).</p>
            </div>
            <a href="{{ route('kelola.halaman.create', array_filter(['website_id' => request('website_id')])) }}"
               class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-4 bg-brand rounded-control font-semibold text-sm text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                Tambah Halaman
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('kelola._tabs')

            @if (session('status'))
                <div role="status" class="rounded-card border border-pass bg-pass-bg px-4 py-3 text-sm font-medium text-pass">
                    {{ session('status') }}
                </div>
            @endif

            <section aria-label="Filter halaman berdasarkan situs" class="bg-paper border border-hairline rounded-card p-4">
                <form method="GET" action="{{ route('kelola.halaman.index') }}" class="flex flex-col sm:flex-row gap-4 items-end">
                    <div class="flex-1 w-full">
                        <label for="website_id" class="block text-sm font-semibold text-ink">Filter Situs</label>
                        <select id="website_id" name="website_id" class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                            <option value="">Semua Situs</option>
                            @foreach ($websites as $site)
                                <option value="{{ $site->id }}" @selected((string) request('website_id') === (string) $site->id)>
                                    [{{ $site->institution->region->kode }}] {{ $site->url }} ({{ $site->pages_count }}/5 halaman)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap px-4 bg-brand text-paper text-sm font-semibold rounded-control hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Tampilkan</button>
                        <a href="{{ route('kelola.halaman.index') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control border border-control bg-paper px-4 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Atur Ulang</a>
                    </div>
                </form>

                @if ($selectedWebsite)
                    @php
                        $lengkap = $selectedWebsite->pages_count === 5 && $selectedWebsite->beranda_count === 1 && $selectedWebsite->layanan_count === 4;
                    @endphp
                    <div class="mt-4 rounded-control border px-4 py-3 text-sm {{ $lengkap ? 'border-pass bg-pass-bg text-pass' : 'border-warning bg-warning-bg text-warning' }}">
                        <strong>Kelengkapan {{ $selectedWebsite->url }}:</strong>
                        {{ $selectedWebsite->pages_count }}/5 halaman ({{ $selectedWebsite->beranda_count }} beranda, {{ $selectedWebsite->layanan_count }} layanan).
                        {{ $lengkap ? 'Standar 5 halaman terpenuhi.' : 'Belum mencapai 5 halaman; peringatan akan tampil di halaman Snapshot hingga dilengkapi.' }}
                    </div>
                @endif
            </section>

            <section aria-label="Tabel daftar halaman" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-kelola-halaman-index-1">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-kelola-halaman-index-1" class="sr-only">Daftar halaman sampel uji per situs</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Situs</th>
                                <th scope="col" class="px-4 py-3 text-center font-semibold text-ink">Urutan</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Tipe</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">URL Halaman & Normalisasi</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @forelse ($pages as $page)
                                <tr class="hover:bg-surface-alt">
                                    <td class="px-4 py-3 text-ink font-medium">
                                        [{{ $page->website->institution->region->kode }}] {{ $page->website->url }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-semibold text-ink">{{ $page->urutan }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-control px-2.5 py-0.5 text-xs font-semibold {{ $page->tipe === 'beranda' ? 'bg-brand-soft text-brand' : 'bg-canvas text-ink' }}">
                                            {{ $page->tipe === 'beranda' ? 'Beranda' : 'Layanan' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-ink break-all">{{ $page->url }}</div>
                                        <div class="text-xs font-mono text-mid-gray mt-0.5 break-all">Norm: {{ $page->url_norm }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('kelola.halaman.edit', $page) }}" aria-label="Ubah halaman {{ $page->url }}" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control text-xs font-semibold text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Ubah</a>
                                            <button type="button"
                                                    aria-label="Hapus halaman {{ $page->url }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-halaman', action: @js(route('kelola.halaman.destroy', $page)), name: @js($page->url) })"
                                                    class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-mid-gray">Belum ada data halaman.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($pages->hasPages())
                    <div class="px-4 py-3 border-t border-hairline bg-surface-alt">{{ $pages->links() }}</div>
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
