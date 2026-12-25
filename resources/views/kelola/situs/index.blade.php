<x-app-layout>
    <x-slot name="title">Kelola Situs</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">Kelola Situs Layanan Publik</h1>
                <p class="mt-1 text-sm text-slate-700">Kelola portal utama & perangkat daerah, status aksesibilitas situs, kelengkapan 5 halaman, dan token survei.</p>
            </div>
            <a href="{{ route('kelola.situs.create') }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-blue-800 rounded-md font-semibold text-sm text-white hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                Tambah Situs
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

            @if ($errors->any())
                <div role="alert" class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section aria-label="Filter daftar situs" class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm">
                <form method="GET" action="{{ route('kelola.situs.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                    <div>
                        <label for="cari" class="block text-sm font-semibold text-slate-800">Cari URL / Instansi</label>
                        <input id="cari" name="cari" type="search" value="{{ request('cari') }}" placeholder="Contoh: penajamkab.go.id"
                               class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="region_id" class="block text-sm font-semibold text-slate-800">Wilayah</label>
                        <select id="region_id" name="region_id" class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                            <option value="">Semua Wilayah</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" @selected((string) request('region_id') === (string) $region->id)>{{ $region->kode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenis" class="block text-sm font-semibold text-slate-800">Kelompok</label>
                        <select id="jenis" name="jenis" class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                            <option value="">Semua Kelompok</option>
                            <option value="portal_utama" @selected(request('jenis') === 'portal_utama')>Portal Utama</option>
                            <option value="perangkat_daerah" @selected(request('jenis') === 'perangkat_daerah')>Perangkat Daerah</option>
                        </select>
                    </div>
                    <div>
                        <label for="status" class="block text-sm font-semibold text-slate-800">Status Situs</label>
                        <select id="status" name="status" class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                            <option value="">Semua Status</option>
                            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                            <option value="gagal_dimuat" @selected(request('status') === 'gagal_dimuat')>Gagal Dimuat</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm font-semibold rounded-md hover:bg-slate-900">Terapkan</button>
                        <a href="{{ route('kelola.situs.index') }}" class="px-4 py-2 border border-slate-400 text-slate-800 text-sm font-semibold rounded-md hover:bg-slate-50">Atur Ulang</a>
                    </div>
                </form>
            </section>

            <section aria-label="Tabel daftar situs" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-kelola-situs-index-1">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="tabel-kelola-situs-index-1" class="sr-only">Daftar situs layanan publik beserta status, kelengkapan 5 halaman, dan token survei</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Situs & Instansi</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Kelompok</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Kelengkapan 5 Halaman</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Status Situs</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Token Survei Publik</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($websites as $website)
                                @php
                                    $isComplete = $website->pages_count === 5 && $website->beranda_count === 1 && $website->layanan_count === 4;
                                @endphp
                                <tr class="hover:bg-slate-50 align-top" x-data="{ openGagal: false }">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900 break-all">{{ $website->url }}</div>
                                        <div class="text-xs text-slate-700 mt-0.5">
                                            {{ $website->institution->region->kode }}: {{ $website->institution->nama }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $website->disurvei ? 'bg-blue-100 text-blue-900' : 'bg-slate-200 text-slate-900' }}">
                                            {{ $website->jenis === 'portal_utama' ? 'Portal Utama' : 'Perangkat Daerah' }}
                                        </span>
                                        <div class="text-xs text-slate-700 mt-1">
                                            {{ $website->disurvei ? 'Disurvei (IPP Penuh)' : 'IPP Teknis' }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isComplete ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                                            {{ $website->pages_count }}/5 Halaman {{ $isComplete ? '(Lengkap)' : '(Belum Lengkap)' }}
                                        </span>
                                        <div class="text-xs text-slate-700 mt-1">
                                            {{ $website->beranda_count }} beranda, {{ $website->layanan_count }} layanan
                                        </div>
                                        <a href="{{ route('kelola.halaman.index', ['website_id' => $website->id]) }}"
                                           class="inline-block mt-1 text-xs font-semibold text-blue-800 underline hover:text-blue-950">
                                            Kelola Halaman
                                        </a>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $website->status === 'aktif' ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-900' }}">
                                            {{ $website->status === 'aktif' ? 'Aktif' : 'Gagal Dimuat' }}
                                        </span>
                                        @if ($website->status === 'gagal_dimuat' && $website->alasan_status)
                                            <p class="mt-1 text-xs text-red-800 max-w-xs">{{ $website->alasan_status }}</p>
                                        @endif

                                        <div class="mt-2">
                                            @if ($website->status === 'aktif')
                                                <button type="button"
                                                        x-ref="pemicuGagal"
                                                        @click="openGagal = !openGagal; if (openGagal) $nextTick(() => $refs.alasanGagal.focus())"
                                                        :aria-expanded="openGagal.toString()"
                                                        aria-controls="form-gagal-{{ $website->id }}"
                                                        class="text-xs font-semibold text-amber-900 underline hover:text-amber-950">
                                                    Tandai Gagal Dimuat
                                                </button>
                                                <form id="form-gagal-{{ $website->id }}" x-show="openGagal" x-cloak @keydown.escape.stop="openGagal = false; $refs.pemicuGagal.focus()" method="POST" action="{{ route('kelola.situs.toggle-status', $website) }}" class="mt-2 p-2.5 rounded-md border border-amber-300 bg-amber-50 space-y-2 max-w-xs">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="gagal_dimuat">
                                                    <label for="alasan-{{ $website->id }}" class="block text-xs font-semibold text-slate-900">Alasan Gagal Dimuat</label>
                                                    <textarea id="alasan-{{ $website->id }}" x-ref="alasanGagal" name="alasan_status" rows="2" required placeholder="Contoh: HTTP 503 / timeout"
                                                              class="block w-full rounded-md border-control text-xs text-slate-900"></textarea>
                                                    <div class="flex gap-2">
                                                        <button type="submit" class="px-2.5 py-1 rounded bg-red-700 text-white text-xs font-semibold hover:bg-red-800">Simpan Status</button>
                                                        <button type="button" @click="openGagal = false; $refs.pemicuGagal.focus()" class="px-2.5 py-1 rounded border border-slate-400 bg-white text-xs font-semibold text-slate-800">Batal</button>
                                                    </div>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('kelola.situs.toggle-status', $website) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="aktif">
                                                    <button type="submit" class="text-xs font-semibold text-emerald-800 underline hover:text-emerald-950">
                                                        Aktifkan Kembali
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($website->disurvei)
                                            @if ($website->survey_token)
                                                <div class="text-xs font-mono text-slate-900 bg-slate-100 border border-slate-300 rounded px-2 py-1 break-all">
                                                    {{ $website->survey_token }}
                                                </div>
                                                <a href="{{ route('survei.publik.show', $website->survey_token) }}" target="_blank" rel="noopener"
                                                   class="inline-block mt-1 text-xs font-semibold text-blue-800 underline hover:text-blue-950">
                                                    Buka Formulir Publik
                                                </a>
                                                <div class="text-xs text-slate-700 mt-0.5">
                                                    Responden valid: {{ $website->valid_survey_count }}
                                                </div>
                                            @else
                                                <span class="text-xs text-amber-900 font-medium">Token belum dibuat</span>
                                            @endif
                                            <form method="POST" action="{{ route('kelola.situs.generate-token', $website) }}" class="mt-2">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-md border border-blue-700 text-xs font-semibold text-blue-900 hover:bg-blue-50">
                                                    {{ $website->survey_token ? 'Buat Ulang Token' : 'Buat Token Survei' }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-700">Tidak disurvei</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('kelola.situs.edit', $website) }}" aria-label="Ubah situs {{ $website->url }}" class="px-3 py-1.5 rounded-md border border-slate-400 text-xs font-semibold text-slate-800 hover:bg-slate-100">Ubah</a>
                                            <button type="button"
                                                    aria-label="Hapus situs {{ $website->url }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-situs', action: @js(route('kelola.situs.destroy', $website)), name: @js($website->url) })"
                                                    class="px-3 py-1.5 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-slate-700">Belum ada data situs yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($websites->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">{{ $websites->links() }}</div>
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
