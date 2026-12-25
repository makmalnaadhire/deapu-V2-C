<x-app-layout>
    <x-slot name="title">Snapshot</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Snapshot Indeks &amp; Perhitungan Ulang</h1>
            <p class="mt-1 text-sm text-mid-gray">
                Hitung ulang dan simpan snapshot nilai IA, IP, IU, IPP (presisi penuh) beserta pemeringkatan terpisah Portal Utama vs Perangkat Daerah.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-card border border-pass bg-pass-bg px-4 py-3 text-sm font-medium text-pass">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-card border border-fail bg-fail-bg px-4 py-3 text-sm font-medium text-fail">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Kartu Status Pra-Snapshot -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-paper border border-hairline rounded-card p-5">
                    <p class="text-xs font-semibold text-mid-gray">Situs Aktif Siap Dinilai</p>
                    <p class="mt-1 text-2xl font-semibold text-ink">{{ $activeWebsitesCount }}</p>
                </div>
                <div class="bg-paper border border-warning rounded-card p-5">
                    <p class="text-xs font-semibold text-warning">Situs Aktif &lt; 5 Halaman</p>
                    <p class="mt-1 text-2xl font-semibold text-warning">{{ $incompleteWebsites->count() }}</p>
                </div>
                <div class="bg-paper border border-fail rounded-card p-5">
                    <p class="text-xs font-semibold text-fail">Situs Gagal Dimuat (Dikecualikan)</p>
                    <p class="mt-1 text-2xl font-semibold text-fail">{{ $failedWebsites->count() }}</p>
                </div>
            </div>

            @if ($incompleteWebsites->isNotEmpty())
                <div class="rounded-card border border-warning bg-warning-bg p-4 text-sm text-warning space-y-2">
                    <p class="font-semibold">Peringatan Kelengkapan 5 Halaman (Tidak Memblokir Snapshot):</p>
                    <p>Situs aktif berikut memiliki kurang dari 5 halaman standar evaluasi (1 beranda + 4 layanan):</p>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($incompleteWebsites as $site)
                            <li>
                                <strong>{{ $site->url }}</strong> ({{ $site->institution->region->kode }}), baru {{ $site->pages_count }}/5 halaman.
                                <a href="{{ route('kelola.halaman.index', ['website_id' => $site->id]) }}" class="underline font-semibold text-brand">Lengkapi</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form Hitung Ulang & Simpan Snapshot -->
            <section aria-label="Buat snapshot indeks baru" class="bg-paper border border-hairline rounded-card p-6">
                <h2 class="text-base font-semibold text-ink">Buat Snapshot Baru (Bobot Setara Eksak 1/3 : 1/3 : 1/3)</h2>
                <p class="mt-1 text-sm text-mid-gray">
                    Seluruh perhitungan disimpan dalam presisi <em>double</em> penuh. Situs berstatus <strong>gagal dimuat</strong> otomatis dikecualikan dari nilai min–max IA dan daftar peringkat.
                </p>

                <form method="POST" action="{{ route('snapshot.store') }}" class="mt-4 flex flex-col sm:flex-row gap-4 items-end">
                    @csrf
                    <div class="flex-1 w-full">
                        <label for="nama" class="block text-sm font-semibold text-ink">Nama Snapshot</label>
                        <input id="nama"
                               name="nama"
                               type="text"
                               required
                               value="{{ old('nama', 'Snapshot Evaluasi '.now()->format('d/m/Y H:i')) }}"
                               class="mt-1 block w-full rounded-control border-control text-sm text-ink focus:border-brand focus:ring-2 focus:ring-brand">
                    </div>
                    <button type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center px-5 bg-brand text-paper text-sm font-semibold rounded-control hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 whitespace-nowrap">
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
            <section aria-label="Riwayat snapshot indeks" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline">
                    <h2 class="text-base font-semibold text-ink">Riwayat Snapshot Tersimpan</h2>
                </div>
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-snapshot-index-1">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-snapshot-index-1" class="sr-only">Daftar riwayat snapshot evaluasi DEAPU</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="sticky left-0 z-10 bg-surface-alt shadow-[inset_-1px_0_0_var(--color-hairline)] px-4 py-3 text-left font-semibold text-ink">Nama Snapshot</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Dibuat Oleh</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Portal Utama (Penuh)</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Perangkat Daerah (Teknis)</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Waktu (WITA)</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @forelse ($snapshots as $snap)
                                <tr class="hover:bg-surface-alt">
                                    <th scope="row" class="sticky left-0 z-10 bg-paper shadow-[inset_-1px_0_0_var(--color-hairline)] min-w-[9rem] px-4 py-3 text-left font-semibold text-ink break-words">{{ $snap->nama }}</th>
                                    <td class="px-4 py-3 text-ink">{{ $snap->pembuat->name }}</td>
                                    <td class="px-4 py-3 text-right text-ink">{{ $snap->penuh_count }}</td>
                                    <td class="px-4 py-3 text-right text-ink">{{ $snap->teknis_count }}</td>
                                    <td class="px-4 py-3 text-mid-gray">{{ $snap->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('dashboard', ['snapshot_id' => $snap->id]) }}" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-brand text-xs font-semibold text-brand hover:bg-brand-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Dasbor</a>
                                            <a href="{{ route('prioritas.index', ['snapshot_id' => $snap->id]) }}" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control text-xs font-semibold text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Peringkat</a>
                                            <button type="button"
                                                    aria-label="Hapus snapshot {{ $snap->nama }}"
                                                    x-data
                                                    @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-snapshot', action: @js(route('snapshot.destroy', $snap)), name: @js($snap->nama) })"
                                                    class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-mid-gray">Belum ada snapshot tersimpan. Klik tombol "Hitung Ulang &amp; Simpan Snapshot" untuk membuat snapshot pertama.</td>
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
