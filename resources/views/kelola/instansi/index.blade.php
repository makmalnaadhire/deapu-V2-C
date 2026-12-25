<x-app-layout>
    <x-slot name="title">Kelola Instansi</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">Kelola Instansi</h1>
                <p class="mt-1 text-sm text-slate-700">Pemerintah daerah dan perangkat daerah pada tiap wilayah penyangga IKN.</p>
            </div>
            <a href="{{ route('kelola.instansi.create') }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-blue-800 rounded-md font-semibold text-sm text-white hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                Tambah Instansi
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

            <section aria-label="Filter instansi" class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm">
                <form method="GET" action="{{ route('kelola.instansi.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label for="cari" class="block text-sm font-semibold text-slate-800">Cari Nama Instansi</label>
                        <input id="cari" name="cari" type="search" value="{{ request('cari') }}" placeholder="Contoh: Dinas Kesehatan"
                               class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="region_id" class="block text-sm font-semibold text-slate-800">Wilayah</label>
                        <select id="region_id" name="region_id" class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                            <option value="">Semua Wilayah</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" @selected((string) request('region_id') === (string) $region->id)>{{ $region->kode }}: {{ $region->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenis" class="block text-sm font-semibold text-slate-800">Jenis Instansi</label>
                        <select id="jenis" name="jenis" class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                            <option value="">Semua Jenis</option>
                            <option value="pemda" @selected(request('jenis') === 'pemda')>Pemerintah Daerah</option>
                            <option value="perangkat_daerah" @selected(request('jenis') === 'perangkat_daerah')>Perangkat Daerah</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm font-semibold rounded-md hover:bg-slate-900">Terapkan</button>
                        <a href="{{ route('kelola.instansi.index') }}" class="px-4 py-2 border border-slate-400 text-slate-800 text-sm font-semibold rounded-md hover:bg-slate-50">Atur Ulang</a>
                    </div>
                </form>
            </section>

            <section aria-label="Tabel daftar instansi" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-kelola-instansi-index-1">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="tabel-kelola-instansi-index-1" class="sr-only">Daftar instansi pemerintah dan perangkat daerah</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Wilayah</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Nama Instansi</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Jenis</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Situs</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($institutions as $institution)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $institution->region->kode }}</td>
                                    <td class="px-4 py-3 text-slate-900">{{ $institution->nama }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $institution->jenis === 'pemda' ? 'bg-blue-100 text-blue-900' : 'bg-slate-200 text-slate-900' }}">
                                            {{ $institution->jenis === 'pemda' ? 'Pemerintah Daerah' : 'Perangkat Daerah' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-slate-800">{{ $institution->websites_count }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('kelola.instansi.edit', $institution) }}" aria-label="Ubah instansi {{ $institution->nama }}" class="px-3 py-1.5 rounded-md border border-slate-400 text-xs font-semibold text-slate-800 hover:bg-slate-100">Ubah</a>
                                            <button type="button"
                                                    aria-label="Hapus instansi {{ $institution->nama }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-instansi', action: @js(route('kelola.instansi.destroy', $institution)), name: @js($institution->nama) })"
                                                    class="px-3 py-1.5 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-700">Belum ada data instansi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($institutions->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">{{ $institutions->links() }}</div>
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
