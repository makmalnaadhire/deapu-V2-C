@php
    use App\Support\NumberFormatter;
@endphp

<x-app-layout>
    <x-slot name="title">Verifikasi Manual</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Verifikasi Manual Sampel Aksesibilitas (&plusmn;10%)</h1>
            <p class="mt-1 text-sm text-mid-gray">
                Sampling acak deterministik per alat (<code>Mt19937</code> berbasis <em>seed</em>), evaluasi ketepatan (<em>precision</em>), dan cakupan kriteria WCAG 2.1 Level A+AA.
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
                <div role="alert" class="rounded-card border border-fail bg-fail-bg px-4 py-3 text-sm font-medium text-fail">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Pembangkit Sampel Deterministik -->
            <section aria-label="Pembangkit sampel acak deterministik" class="bg-paper border border-hairline rounded-card p-6">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div class="space-y-1">
                        <h2 class="text-base font-semibold text-ink">Bangkitkan Sampel Acak &plusmn;10% per Alat</h2>
                        <p class="text-xs text-mid-gray">
                            Ukuran sampel mengikuti rumus <code>max(1, ceil(n &times; 0,10))</code> untuk masing-masing alat. Memasukkan <em>seed</em> yang sama menjamin daftar sampel 100% dapat direproduksi.
                            @if ($summary['current_seed'])
                                Seed aktif saat ini: <strong class="font-mono text-ink">{{ $summary['current_seed'] }}</strong>.
                            @endif
                        </p>
                    </div>

                    <div x-data="{ seedValue: @js((string) old('seed', $summary['current_seed'] ?? '')) }"
                         class="flex flex-col sm:flex-row gap-3 items-end">
                        <div>
                            <label for="seed" class="block text-xs font-semibold text-ink">Angka Seed (Opsional)</label>
                            <input id="seed"
                                   name="seed"
                                   type="number"
                                   min="1"
                                   max="2000000000"
                                   x-model="seedValue"
                                   placeholder="Otomatis bila kosong"
                                   class="mt-1 block w-48 rounded-control border border-control bg-paper text-sm text-ink focus:border-brand focus:ring-1 focus:ring-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                        </div>
                        <button type="button"
                                @click="$dispatch('open-modal', 'confirm-generate-verification')"
                                class="inline-flex min-h-[44px] items-center justify-center px-4 bg-brand text-paper text-sm font-medium rounded-control hover:bg-brand-strong transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 whitespace-nowrap">
                            Bangkitkan Sampel &plusmn;10%
                        </button>

                        <x-modal name="confirm-generate-verification" maxWidth="md" focusable labelledBy="confirm-generate-verification-title">
                            <div class="p-6 space-y-5 bg-paper">
                                <div class="flex items-start gap-3.5">
                                    <span class="inline-flex items-center justify-center w-10 h-10 shrink-0 rounded-control border border-warning bg-warning-bg text-warning" aria-hidden="true">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0 space-y-1">
                                        <h2 id="confirm-generate-verification-title" class="text-lg font-semibold text-ink tracking-tight">
                                            Konfirmasi Bangkitkan Sampel Verifikasi
                                        </h2>
                                        <p class="text-sm text-mid-gray leading-relaxed">
                                            Antrean sampel verifikasi manual sebelumnya akan diganti dengan sampel baru. Tindakan ini tidak dapat dibatalkan.
                                        </p>
                                    </div>
                                </div>

                                <div class="bg-surface-alt border border-hairline rounded-control px-3.5 py-2.5 space-y-1">
                                    <p class="text-xs font-medium text-mid-gray">Konfigurasi Seed</p>
                                    <p class="text-sm font-semibold text-ink tabular-nums" x-text="seedValue ? 'Seed: ' + seedValue : 'Otomatis (acak baru)'"></p>
                                </div>

                                <form method="POST"
                                      action="{{ route('verifikasi.generate') }}"
                                      class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-4 border-t border-hairline">
                                    @csrf
                                    <input type="hidden" name="seed" :value="seedValue">

                                    <x-secondary-button type="button"
                                                        x-on:click="$dispatch('close')"
                                                        class="min-h-[44px] w-full sm:w-auto">
                                        Batal
                                    </x-secondary-button>

                                    <x-danger-button type="submit"
                                                     class="min-h-[44px] w-full sm:w-auto">
                                        Ya, Bangkitkan Sampel
                                    </x-danger-button>
                                </form>
                            </div>
                        </x-modal>
                    </div>
                </div>
            </section>

            <!-- Ringkasan Ketepatan per Alat & Cakupan WCAG A+AA -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <section aria-label="Ringkasan ketepatan per alat" class="bg-paper border border-hairline rounded-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-hairline">
                        <h2 class="text-base font-semibold text-ink">Ringkasan Ketepatan (Precision) per Alat</h2>
                        <p class="text-xs text-mid-gray mt-0.5">Ketepatan = Benar Masalah / (Benar Masalah + Positif Palsu) &times; 100%.</p>
                    </div>
                    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-verifikasi-index-1">
                        <table class="min-w-full divide-y divide-hairline text-sm">
                            <caption id="tabel-verifikasi-index-1" class="sr-only">Tabel ketepatan hasil verifikasi manual per alat audit</caption>
                            <thead class="bg-surface-alt">
                                <tr>
                                    <th scope="col" class="px-4 py-2.5 text-left font-semibold text-ink">Alat</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold text-ink">Populasi</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold text-ink">Sampel</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold text-ink">Benar</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold text-ink">Palsu</th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold text-ink">Ketepatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline bg-paper">
                                @foreach ($summary['ketepatan_per_alat'] as $row)
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold text-ink">{{ $row['label'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-ink">{{ $row['populasi_masalah'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-ink">{{ $row['total_sampel'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-pass font-semibold">{{ $row['benar_masalah'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-fail font-semibold">{{ $row['positif_palsu'] }}</td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-brand">
                                            {{ $row['ketepatan_persen'] !== null ? NumberFormatter::format($row['ketepatan_persen']).'%' : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section aria-label="Cakupan kriteria WCAG 2.1 Level A dan AA" class="bg-paper border border-hairline rounded-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-hairline">
                        <h2 class="text-base font-semibold text-ink">Cakupan Kriteria WCAG 2.1 Level A + AA</h2>
                        <p class="text-xs text-mid-gray mt-0.5">
                            Total kriteria unik terdeteksi gabungan 3 alat: <strong>{{ $summary['cakupan_wcag']['total_kriteria_union'] }}</strong> dari {{ $summary['cakupan_wcag']['total_kriteria_standar_wcag_a_aa'] }} kriteria baku ({{ NumberFormatter::format($summary['cakupan_wcag']['cakupan_gabungan_terhadap_standar_50_persen']) }}%).
                        </p>
                    </div>
                    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-verifikasi-index-2">
                        <table class="min-w-full divide-y divide-hairline text-sm">
                            <caption id="tabel-verifikasi-index-2" class="sr-only">Tabel cakupan kriteria WCAG A dan AA per alat audit</caption>
                            <thead class="bg-surface-alt">
                                <tr>
                                    <th scope="col" class="px-4 py-2.5 text-left font-semibold text-ink">Alat</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold text-ink">Masalah Unik</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold text-ink">Kriteria WCAG</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold text-ink">% vs Union</th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold text-ink">% vs 50 Baku</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline bg-paper">
                                @foreach ($summary['cakupan_wcag']['per_alat'] as $cov)
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold text-ink">{{ $cov['label'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-ink">
                                            {{ $cov['jumlah_masalah_terdeteksi'] }} ({{ NumberFormatter::format($cov['proporsi_masalah_persen']) }}%)
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-semibold text-ink">{{ $cov['jumlah_kriteria_wcag'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-brand font-semibold">{{ NumberFormatter::format($cov['cakupan_terhadap_union_persen']) }}%</td>
                                        <td class="px-4 py-2.5 text-right text-ink">{{ NumberFormatter::format($cov['cakupan_terhadap_standar_50_persen']) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <!-- Filter Antrean Verifikasi -->
            <section aria-label="Filter daftar sampel verifikasi" class="bg-paper border border-hairline rounded-card p-4">
                <form method="GET" action="{{ route('verifikasi.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                    <div>
                        <label for="alat" class="block text-sm font-semibold text-ink">Filter Alat Sampel</label>
                        <select id="alat" name="alat" class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                            <option value="">Semua Alat</option>
                            <option value="axe" @selected(request('alat') === 'axe')>axe DevTools</option>
                            <option value="wave" @selected(request('alat') === 'wave')>WAVE</option>
                            <option value="equal_access" @selected(request('alat') === 'equal_access')>IBM Equal Access</option>
                        </select>
                    </div>
                    <div>
                        <label for="hasil" class="block text-sm font-semibold text-ink">Filter Status Hasil</label>
                        <select id="hasil" name="hasil" class="mt-1 block w-full rounded-control border-control text-sm text-ink">
                            <option value="">Semua Status</option>
                            <option value="menunggu" @selected(request('hasil') === 'menunggu')>Menunggu</option>
                            <option value="benar_masalah" @selected(request('hasil') === 'benar_masalah')>Benar Masalah</option>
                            <option value="positif_palsu" @selected(request('hasil') === 'positif_palsu')>Positif Palsu</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap px-4 bg-brand text-paper text-sm font-semibold rounded-control hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Terapkan</button>
                        <a href="{{ route('verifikasi.index') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control border border-control bg-paper px-4 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Atur Ulang</a>
                    </div>
                </form>
            </section>

            <!-- Tabel Penandaan Sampel -->
            <section aria-label="Daftar sampel verifikasi manual" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-verifikasi-index-3">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-verifikasi-index-3" class="sr-only">Daftar sampel masalah unik aksesibilitas untuk verifikasi manual peneliti</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Alat &amp; WCAG</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Halaman &amp; Selector</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Penandaan Hasil &amp; Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @forelse ($verifications as $ver)
                                <tr class="align-top hover:bg-surface-alt">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded bg-brand-soft px-2 py-0.5 text-xs font-semibold text-brand">
                                            {{ $ver->alat_sampel }}
                                        </span>
                                        <div class="mt-1 font-semibold text-ink">WCAG {{ $ver->uniqueIssue->kriteria_wcag }}</div>
                                        <div class="text-xs text-mid-gray">Seed: {{ $ver->seed }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-ink break-all">{{ $ver->uniqueIssue->page->url }}</div>
                                        <div class="text-xs text-mid-gray mt-0.5">
                                            {{ $ver->uniqueIssue->page->website->institution->region->kode }}: {{ $ver->uniqueIssue->page->website->institution->nama }}
                                        </div>
                                        <code class="mt-1.5 inline-block rounded bg-canvas border border-hairline px-2 py-1 text-xs font-mono text-ink break-all">
                                            {{ $ver->uniqueIssue->selector_norm }}
                                        </code>
                                    </td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('verifikasi.update', $ver) }}" class="space-y-2 max-w-md">
                                            @csrf
                                            @method('PATCH')
                                            <div class="flex flex-col sm:flex-row gap-2">
                                                <div class="flex-1">
                                                    <label for="hasil-{{ $ver->id }}" class="sr-only">Hasil verifikasi sampel {{ $ver->id }}</label>
                                                    <select id="hasil-{{ $ver->id }}" name="hasil" class="block w-full rounded-control border-control text-xs font-semibold text-ink">
                                                        <option value="menunggu" @selected($ver->hasil === 'menunggu')>Menunggu</option>
                                                        <option value="benar_masalah" @selected($ver->hasil === 'benar_masalah')>Benar Masalah (True Positive)</option>
                                                        <option value="positif_palsu" @selected($ver->hasil === 'positif_palsu')>Positif Palsu (False Positive)</option>
                                                    </select>
                                                </div>
                                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control bg-brand text-xs font-semibold text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                                    Simpan
                                                </button>
                                            </div>
                                            <div>
                                                <label for="catatan-{{ $ver->id }}" class="sr-only">Catatan verifikasi sampel {{ $ver->id }}</label>
                                                <input id="catatan-{{ $ver->id }}"
                                                       name="catatan"
                                                       type="text"
                                                       value="{{ $ver->catatan }}"
                                                       placeholder="Catatan pemeriksaan elemen DOM / visual..."
                                                       class="block w-full rounded-control border-control text-xs text-ink">
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-mid-gray">
                                        Belum ada antrean sampel verifikasi. Klik tombol <strong>Bangkitkan Sampel &plusmn;10%</strong> di atas setelah mengimpor hasil audit.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($verifications->hasPages())
                    <div class="px-4 py-3 border-t border-hairline bg-surface-alt">{{ $verifications->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
