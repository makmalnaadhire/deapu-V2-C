<x-app-layout>
    <x-slot name="title">Kelola Wilayah</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Kelola Wilayah Penyangga IKN</h1>
                <p class="mt-1 text-sm text-mid-gray">Daftar kabupaten/kota objek evaluasi DEAPU.</p>
            </div>
            <a href="{{ route('kelola.wilayah.create') }}"
               class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-4 bg-brand rounded-control font-semibold text-sm text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                Tambah Wilayah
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

            <section aria-label="Tabel daftar wilayah" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-kelola-wilayah-index-1">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-kelola-wilayah-index-1" class="sr-only">Daftar wilayah penyangga IKN</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Kode</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Nama Wilayah</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Jumlah Instansi</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Jumlah Situs</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @forelse ($regions as $region)
                                <tr class="hover:bg-surface-alt">
                                    <td class="px-4 py-3 font-semibold text-ink">{{ $region->kode }}</td>
                                    <td class="px-4 py-3 text-ink">{{ $region->nama }}</td>
                                    <td class="px-4 py-3 text-right text-ink">{{ $region->institutions_count }}</td>
                                    <td class="px-4 py-3 text-right text-ink">{{ $region->websites_count }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('kelola.wilayah.edit', $region) }}" aria-label="Ubah wilayah {{ $region->nama }}"
                                               class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control text-xs font-semibold text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                                Ubah
                                            </a>
                                            <button type="button"
                                                    aria-label="Hapus wilayah {{ $region->nama }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-wilayah', action: @js(route('kelola.wilayah.destroy', $region)), name: @js($region->kode.' - '.$region->nama) })"
                                                    class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-mid-gray">Belum ada data wilayah.</td>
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
