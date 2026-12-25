<x-app-layout>
    <x-slot name="title">Kelola Instansi</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Kelola Instansi</h1>
                <p class="mt-1 text-sm text-mid-gray">Pemerintah daerah dan perangkat daerah pada tiap wilayah penyangga IKN.</p>
            </div>
            <a href="{{ route('kelola.instansi.create') }}"
               class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-4 bg-brand rounded-control font-semibold text-sm text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                Tambah Instansi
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

            <section aria-label="Filter instansi" class="bg-paper border border-hairline rounded-card p-4">
                <form method="GET" action="{{ route('kelola.instansi.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label for="cari" class="block text-sm font-semibold text-ink">Cari Nama Instansi</label>
                        <input id="cari" name="cari" type="search" value="{{ request('cari') }}" placeholder="Contoh: Dinas Kesehatan"
                               class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                    </div>
                    <div>
                        <label for="region_id" class="block text-sm font-semibold text-ink">Wilayah</label>
                        <select id="region_id" name="region_id" class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                            <option value="">Semua Wilayah</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" @selected((string) request('region_id') === (string) $region->id)>{{ $region->kode }}: {{ $region->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenis" class="block text-sm font-semibold text-ink">Jenis Instansi</label>
                        <select id="jenis" name="jenis" class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                            <option value="">Semua Jenis</option>
                            <option value="pemda" @selected(request('jenis') === 'pemda')>Pemerintah Daerah</option>
                            <option value="perangkat_daerah" @selected(request('jenis') === 'perangkat_daerah')>Perangkat Daerah</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap px-4 bg-brand text-paper text-sm font-semibold rounded-control hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Terapkan</button>
                        <a href="{{ route('kelola.instansi.index') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control border border-control bg-paper px-4 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Atur Ulang</a>
                    </div>
                </form>
            </section>

            <section aria-label="Tabel daftar instansi" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-kelola-instansi-index-1">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-kelola-instansi-index-1" class="sr-only">Daftar instansi pemerintah dan perangkat daerah</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Wilayah</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Nama Instansi</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Jenis</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Situs</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @forelse ($institutions as $institution)
                                <tr class="hover:bg-surface-alt">
                                    <td class="px-4 py-3 font-semibold text-ink">{{ $institution->region->kode }}</td>
                                    <td class="px-4 py-3 text-ink">{{ $institution->nama }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-control px-2.5 py-0.5 text-xs font-semibold {{ $institution->jenis === 'pemda' ? 'bg-brand-soft text-brand' : 'bg-canvas text-ink' }}">
                                            {{ $institution->jenis === 'pemda' ? 'Pemerintah Daerah' : 'Perangkat Daerah' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-ink">{{ $institution->websites_count }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('kelola.instansi.edit', $institution) }}" aria-label="Ubah instansi {{ $institution->nama }}" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control text-xs font-semibold text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Ubah</a>
                                            <button type="button"
                                                    aria-label="Hapus instansi {{ $institution->nama }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-instansi', action: @js(route('kelola.instansi.destroy', $institution)), name: @js($institution->nama) })"
                                                    class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-mid-gray">Belum ada data instansi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($institutions->hasPages())
                    <div class="px-4 py-3 border-t border-hairline bg-surface-alt">{{ $institutions->links() }}</div>
                @endif
            </section>
        </div>
    </div>

    <x-confirm-delete-modal
        name="confirm-delete-instansi"
        title="Konfirmasi Hapus Instansi"
        warning="Seluruh situs dan data evaluasi yang berada di bawah instansi ini akan ikut terhapus secara permanen. Tindakan ini tidak dapat dibatalkan."
    />
</x-app-layout>
