<x-app-layout>
    <x-slot name="title">Kelola Wilayah</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">Kelola Wilayah Penyangga IKN</h1>
                <p class="mt-1 text-sm text-slate-700">Daftar kabupaten/kota objek evaluasi DEAPU.</p>
            </div>
            <a href="{{ route('kelola.wilayah.create') }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-blue-800 rounded-md font-semibold text-sm text-white hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                Tambah Wilayah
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

            <section aria-label="Tabel daftar wilayah" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-kelola-wilayah-index-1">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="tabel-kelola-wilayah-index-1" class="sr-only">Daftar wilayah penyangga IKN</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Kode</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Nama Wilayah</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Jumlah Instansi</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Jumlah Situs</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($regions as $region)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-bold text-slate-900">{{ $region->kode }}</td>
                                    <td class="px-4 py-3 text-slate-900">{{ $region->nama }}</td>
                                    <td class="px-4 py-3 text-right text-slate-800">{{ $region->institutions_count }}</td>
                                    <td class="px-4 py-3 text-right text-slate-800">{{ $region->websites_count }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('kelola.wilayah.edit', $region) }}" aria-label="Ubah wilayah {{ $region->nama }}"
                                               class="px-3 py-1.5 rounded-md border border-slate-400 text-xs font-semibold text-slate-800 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                                                Ubah
                                            </a>
                                            <button type="button"
                                                    aria-label="Hapus wilayah {{ $region->nama }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-wilayah', action: @js(route('kelola.wilayah.destroy', $region)), name: @js($region->kode.' - '.$region->nama) })"
                                                    class="px-3 py-1.5 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-700">Belum ada data wilayah.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <x-confirm-delete-modal
        name="confirm-delete-wilayah"
        title="Konfirmasi Hapus Wilayah"
        warning="Seluruh instansi, situs, dan halaman uji yang terhubung ke wilayah ini akan ikut terhapus secara permanen. Tindakan ini tidak dapat dibatalkan."
    />
</x-app-layout>
