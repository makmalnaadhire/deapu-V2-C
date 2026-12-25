<x-app-layout>
    <x-slot name="title">Kelola Situs</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Kelola Situs Layanan Publik</h1>
                <p class="mt-1 text-sm text-mid-gray">Kelola portal utama & perangkat daerah, status aksesibilitas situs, kelengkapan 5 halaman, dan token survei.</p>
            </div>
            <a href="{{ route('kelola.situs.create') }}"
               class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-4 bg-brand rounded-control font-semibold text-sm text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                Tambah Situs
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

            @if ($errors->any())
                <div role="alert" class="rounded-card border border-fail bg-fail-bg px-4 py-3 text-sm font-medium text-fail">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section aria-label="Filter daftar situs" class="bg-paper border border-hairline rounded-card p-4">
                <form method="GET" action="{{ route('kelola.situs.index') }}" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto] gap-4 items-end">
                    <div>
                        <label for="cari" class="block text-sm font-semibold text-ink">Cari URL / Instansi</label>
                        <input id="cari" name="cari" type="search" value="{{ request('cari') }}" placeholder="Contoh: penajamkab.go.id"
                               class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                    </div>
                    <div>
                        <label for="region_id" class="block text-sm font-semibold text-ink">Wilayah</label>
                        <select id="region_id" name="region_id" class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                            <option value="">Semua Wilayah</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" @selected((string) request('region_id') === (string) $region->id)>{{ $region->kode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenis" class="block text-sm font-semibold text-ink">Kelompok</label>
                        <select id="jenis" name="jenis" class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                            <option value="">Semua Kelompok</option>
                            <option value="portal_utama" @selected(request('jenis') === 'portal_utama')>Portal Utama</option>
                            <option value="perangkat_daerah" @selected(request('jenis') === 'perangkat_daerah')>Perangkat Daerah</option>
                        </select>
                    </div>
                    <div>
                        <label for="status" class="block text-sm font-semibold text-ink">Status Situs</label>
                        <select id="status" name="status" class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                            <option value="">Semua Status</option>
                            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                            <option value="gagal_dimuat" @selected(request('status') === 'gagal_dimuat')>Gagal Dimuat</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap px-4 bg-brand text-paper text-sm font-semibold rounded-control hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Terapkan</button>
                        <a href="{{ route('kelola.situs.index') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control border border-control bg-paper px-4 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Atur Ulang</a>
                    </div>
                </form>
            </section>

            <section aria-label="Tabel daftar situs" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-kelola-situs-index-1">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-kelola-situs-index-1" class="sr-only">Daftar situs layanan publik beserta status, kelengkapan 5 halaman, dan token survei</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="px-2.5 py-3 text-left font-semibold text-ink">Situs & Instansi</th>
                                <th scope="col" class="px-2.5 py-3 text-left font-semibold text-ink">Kelompok</th>
                                <th scope="col" class="px-2.5 py-3 text-left font-semibold text-ink">Kelengkapan 5 Halaman</th>
                                <th scope="col" class="px-2.5 py-3 text-left font-semibold text-ink">Status Situs</th>
                                <th scope="col" class="px-2.5 py-3 text-left font-semibold text-ink">Token Survei Publik</th>
                                <th scope="col" class="px-2.5 py-3 text-right font-semibold text-ink">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @forelse ($websites as $website)
                                @php
                                    $isComplete = $website->pages_count === 5 && $website->beranda_count === 1 && $website->layanan_count === 4;
                                @endphp
                                <tr class="hover:bg-surface-alt align-top" x-data="{ openGagal: false }">
                                    <td class="px-2.5 py-3">
                                        <div class="min-w-[10rem] font-semibold text-ink break-words">{{ $website->url }}</div>
                                        <div class="text-xs text-mid-gray mt-0.5">
                                            {{ $website->institution->region->kode }}: {{ $website->institution->nama }}
                                        </div>
                                    </td>
                                    <td class="px-2.5 py-3">
                                        <span class="whitespace-nowrap inline-flex items-center rounded-control px-2.5 py-0.5 text-xs font-semibold {{ $website->disurvei ? 'bg-brand-soft text-brand' : 'bg-canvas text-ink' }}">
                                            {{ $website->jenis === 'portal_utama' ? 'Portal Utama' : 'Perangkat Daerah' }}
                                        </span>
                                        <div class="text-xs text-mid-gray mt-1">
                                            {{ $website->disurvei ? 'Disurvei (IPP Penuh)' : 'IPP Teknis' }}
                                        </div>
                                    </td>
                                    <td class="px-2.5 py-3">
                                        <span class="whitespace-nowrap inline-flex items-center rounded-control px-2.5 py-0.5 text-xs font-semibold {{ $isComplete ? 'bg-pass-bg text-pass' : 'bg-warning-bg text-warning' }}">
                                            {{ $website->pages_count }}/5 Halaman {{ $isComplete ? '(Lengkap)' : '(Belum Lengkap)' }}
                                        </span>
                                        <div class="text-xs text-mid-gray mt-1">
                                            {{ $website->beranda_count }} beranda, {{ $website->layanan_count }} layanan
                                        </div>
                                        <a href="{{ route('kelola.halaman.index', ['website_id' => $website->id]) }}"
                                           class="inline-block mt-1 text-xs font-semibold text-brand underline underline-offset-4 hover:text-brand-strong">
                                            Kelola Halaman
                                        </a>
                                    </td>
                                    <td class="px-2.5 py-3">
                                        <span class="whitespace-nowrap inline-flex items-center rounded-control px-2.5 py-0.5 text-xs font-semibold {{ $website->status === 'aktif' ? 'bg-pass-bg text-pass' : 'bg-fail-bg text-fail' }}">
                                            {{ $website->status === 'aktif' ? 'Aktif' : 'Gagal Dimuat' }}
                                        </span>
                                        @if ($website->status === 'gagal_dimuat' && $website->alasan_status)
                                            <p class="mt-1 text-xs text-fail max-w-xs">{{ $website->alasan_status }}</p>
                                        @endif

                                        <div class="mt-2">
                                            @if ($website->status === 'aktif')
                                                <button type="button"
                                                        x-ref="pemicuGagal"
                                                        @click="openGagal = !openGagal; if (openGagal) $nextTick(() => $refs.alasanGagal.focus())"
                                                        :aria-expanded="openGagal.toString()"
                                                        aria-controls="form-gagal-{{ $website->id }}"
                                                        class="inline-flex min-h-[44px] items-center text-left text-xs font-semibold text-warning underline hover:text-warning">
                                                    Tandai Gagal Dimuat
                                                </button>
                                                <form id="form-gagal-{{ $website->id }}" x-show="openGagal" x-cloak @keydown.escape.stop="openGagal = false; $refs.pemicuGagal.focus()" method="POST" action="{{ route('kelola.situs.toggle-status', $website) }}" class="mt-2 p-2.5 rounded-control border border-warning bg-warning-bg space-y-2 max-w-xs">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="gagal_dimuat">
                                                    <label for="alasan-{{ $website->id }}" class="block text-xs font-semibold text-ink">Alasan Gagal Dimuat</label>
                                                    <textarea id="alasan-{{ $website->id }}" x-ref="alasanGagal" name="alasan_status" rows="2" required placeholder="Contoh: HTTP 503 / timeout"
                                                              class="block w-full rounded-control border-control text-xs text-ink"></textarea>
                                                    <div class="flex gap-2">
                                                        <button type="submit" class="px-2.5 py-1 rounded bg-fail text-paper text-xs font-semibold hover:bg-fail">Simpan Status</button>
                                                        <button type="button" @click="openGagal = false; $refs.pemicuGagal.focus()" class="px-2.5 py-1 rounded border border-control bg-paper text-xs font-semibold text-ink">Batal</button>
                                                    </div>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('kelola.situs.toggle-status', $website) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="aktif">
                                                    <button type="submit" class="inline-flex min-h-[44px] items-center text-xs font-semibold text-pass underline hover:text-pass">
                                                        Aktifkan Kembali
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-2.5 py-3">
                                        @if ($website->disurvei)
                                            @if ($website->survey_token)
                                                <div class="min-w-[9rem] text-xs font-mono text-ink bg-canvas border border-hairline rounded px-2 py-1 break-all">
                                                    {{ $website->survey_token }}
                                                </div>
                                                <a href="{{ route('survei.publik.show', $website->survey_token) }}" target="_blank" rel="noopener"
                                                   class="inline-block mt-1 text-xs font-semibold text-brand underline underline-offset-4 hover:text-brand-strong">
                                                    Buka Formulir Publik
                                                </a>
                                                <div class="text-xs text-mid-gray mt-0.5">
                                                    Responden valid: {{ $website->valid_survey_count }}
                                                </div>
                                            @else
                                                <span class="text-xs text-warning font-medium">Token belum dibuat</span>
                                            @endif
                                            <form method="POST" action="{{ route('kelola.situs.generate-token', $website) }}" class="mt-2">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap px-3 rounded-control border border-control bg-paper text-xs font-semibold text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                                    {{ $website->survey_token ? 'Buat Ulang Token' : 'Buat Token Survei' }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-mid-gray">Tidak disurvei</span>
                                        @endif
                                    </td>
                                    <td class="px-2.5 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('kelola.situs.edit', $website) }}" aria-label="Ubah situs {{ $website->url }}" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control text-xs font-semibold text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Ubah</a>
                                            <button type="button"
                                                    aria-label="Hapus situs {{ $website->url }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-situs', action: @js(route('kelola.situs.destroy', $website)), name: @js($website->url) })"
                                                    class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-mid-gray">Belum ada data situs yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($websites->hasPages())
                    <div class="px-2.5 py-3 border-t border-hairline bg-surface-alt">{{ $websites->links() }}</div>
                @endif
            </section>
        </div>
    </div>

    <x-confirm-delete-modal
        name="confirm-delete-situs"
        title="Konfirmasi Hapus Situs"
        warning="Seluruh halaman uji, temuan audit, data Lighthouse, dan skor terkait situs ini akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan."
    />
</x-app-layout>
