<x-app-layout>
    <x-slot name="title">Snapshot</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="font-bold text-xl text-slate-900 leading-tight">Snapshot Indeks &amp; Perhitungan Ulang</h1>
            <p class="mt-1 text-sm text-slate-700">
                Hitung ulang dan simpan snapshot nilai IA, IP, IU, IPP (presisi penuh) beserta pemeringkatan terpisah Portal Utama vs Perangkat Daerah.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Kartu Status Pra-Snapshot -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white border border-slate-200 rounded-lg p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-slate-700">Situs Aktif Siap Dinilai</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $activeWebsitesCount }}</p>
                </div>
                <div class="bg-white border border-amber-300 rounded-lg p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-amber-900">Situs Aktif &lt; 5 Halaman</p>
                    <p class="mt-1 text-2xl font-bold text-amber-950">{{ $incompleteWebsites->count() }}</p>
                </div>
                <div class="bg-white border border-red-300 rounded-lg p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-red-900">Situs Gagal Dimuat (Dikecualikan)</p>
                    <p class="mt-1 text-2xl font-bold text-red-900">{{ $failedWebsites->count() }}</p>
                </div>
            </div>

            @if ($incompleteWebsites->isNotEmpty())
                <div class="rounded-lg border border-amber-400 bg-amber-50 p-4 text-sm text-amber-950 space-y-2">
                    <p class="font-bold">Peringatan Kelengkapan 5 Halaman (Tidak Memblokir Snapshot):</p>
                    <p>Situs aktif berikut memiliki kurang dari 5 halaman standar evaluasi (1 beranda + 4 layanan):</p>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($incompleteWebsites as $site)
                            <li>
                                <strong>{{ $site->url }}</strong> ({{ $site->institution->region->kode }}), baru {{ $site->pages_count }}/5 halaman.
                                <a href="{{ route('kelola.halaman.index', ['website_id' => $site->id]) }}" class="underline font-semibold text-blue-900">Lengkapi</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form Hitung Ulang & Simpan Snapshot -->
            <section aria-label="Buat snapshot indeks baru" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6">
                <h2 class="text-base font-bold text-slate-900">Buat Snapshot Baru (Bobot Setara Eksak 1/3 : 1/3 : 1/3)</h2>
                <p class="mt-1 text-sm text-slate-700">
                    Seluruh perhitungan disimpan dalam presisi <em>double</em> penuh. Situs berstatus <strong>gagal dimuat</strong> otomatis dikecualikan dari nilai min–max IA dan daftar peringkat.
                </p>

                <form method="POST" action="{{ route('snapshot.store') }}" class="mt-4 flex flex-col sm:flex-row gap-4 items-end">
                    @csrf
                    <div class="flex-1 w-full">
                        <label for="nama" class="block text-sm font-semibold text-slate-800">Nama Snapshot</label>
                        <input id="nama"
                               name="nama"
                               type="text"
                               required
                               value="{{ old('nama', 'Snapshot Evaluasi '.now()->format('d/m/Y H:i')) }}"
                               class="mt-1 block w-full rounded-md border-control text-sm text-slate-900 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                    </div>
                    <button type="submit"
                            class="px-5 py-2.5 bg-blue-800 text-white text-sm font-semibold rounded-md hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2 whitespace-nowrap">
                        Hitung Ulang &amp; Simpan Snapshot
                    </button>
                </form>
            </section>

            @if ($latestSnapshot)
                <x-snapshot-warnings
                    :warnings="$latestSnapshot->catatan_peringatan"
                    :title="'Catatan Peringatan pada Snapshot Terakhir (' . $latestSnapshot->nama . ')'"
                />
            @endif

            <!-- Riwayat Snapshot -->
            <section aria-label="Riwayat snapshot indeks" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h2 class="text-base font-bold text-slate-900">Riwayat Snapshot Tersimpan</h2>
                </div>
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-snapshot-index-1">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="tabel-snapshot-index-1" class="sr-only">Daftar riwayat snapshot evaluasi DEAPU</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="sticky left-0 z-10 bg-slate-50 shadow-[inset_-1px_0_0_var(--color-hairline)] px-4 py-3 text-left font-semibold text-slate-800">Nama Snapshot</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Dibuat Oleh</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Portal Utama (Penuh)</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Perangkat Daerah (Teknis)</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Waktu (WITA)</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($snapshots as $snap)
                                <tr class="hover:bg-slate-50">
                                    <th scope="row" class="sticky left-0 z-10 bg-paper shadow-[inset_-1px_0_0_var(--color-hairline)] min-w-[9rem] px-4 py-3 text-left font-semibold text-slate-900 break-words">{{ $snap->nama }}</th>
                                    <td class="px-4 py-3 text-slate-800">{{ $snap->pembuat->name }}</td>
                                    <td class="px-4 py-3 text-right text-slate-900">{{ $snap->penuh_count }}</td>
                                    <td class="px-4 py-3 text-right text-slate-900">{{ $snap->teknis_count }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $snap->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('dashboard', ['snapshot_id' => $snap->id]) }}" class="px-3 py-1.5 rounded-md border border-blue-700 text-xs font-semibold text-blue-900 hover:bg-blue-50">Dasbor</a>
                                            <a href="{{ route('prioritas.index', ['snapshot_id' => $snap->id]) }}" class="px-3 py-1.5 rounded-md border border-slate-400 text-xs font-semibold text-slate-800 hover:bg-slate-100">Peringkat</a>
                                            <button type="button"
                                                    aria-label="Hapus snapshot {{ $snap->nama }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-snapshot', action: @js(route('snapshot.destroy', $snap)), name: @js($snap->nama) })"
                                                    class="px-3 py-1.5 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-slate-700">Belum ada snapshot tersimpan. Klik tombol "Hitung Ulang &amp; Simpan Snapshot" untuk membuat snapshot pertama.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <x-confirm-delete-modal
        name="confirm-delete-snapshot"
        title="Konfirmasi Hapus Snapshot"
        warning="Menghapus snapshot ini juga menghapus seluruh skor peringkat yang tersimpan di dalamnya. Tindakan ini tidak dapat dibatalkan."
    />
</x-app-layout>
