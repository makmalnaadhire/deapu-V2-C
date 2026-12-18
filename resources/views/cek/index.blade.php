<x-public-scanner-layout title="Pindai URL Otomatis | DEAPU">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-6">
            <section aria-labelledby="judul-pindai-publik"
                     x-data="deapuPublicScanner(@js(route('cek.scan')), @js(csrf_token()))"
                     class="bg-paper border border-hairline rounded-card p-5 sm:p-6 space-y-5">
                <div class="border-b border-hairline pb-4">
                    <h1 id="judul-pindai-publik" class="text-2xl sm:text-3xl font-semibold text-ink tracking-tight">
                        Pindai URL Otomatis
                    </h1>
                    <p class="mt-2 text-sm text-mid-gray leading-relaxed">
                        Evaluasi langsung satu halaman situs publik menggunakan mesin Google PageSpeed Insights API v5 untuk melihat skor Performa, Aksesibilitas (axe-core), Praktik Terbaik, serta SEO tanpa perlu masuk akun.
                    </p>
                </div>

                {{-- Wilayah alert dan status selalu ada di DOM agar isinya dibacakan saat berubah --}}
                <p role="status" class="sr-only" x-text="announcement"></p>
                <div role="alert">
                <div x-show="errorMessage !== ''"
                     x-cloak
                     class="bg-fail-bg border border-fail text-fail rounded-control p-4 flex items-start gap-3">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <div class="min-w-0 space-y-1">
                        <p class="text-sm font-semibold">Pemindaian Tidak Dapat Dilanjutkan</p>
                        <p id="galat-url-publik" class="text-sm leading-relaxed" x-text="errorMessage"></p>
                    </div>
                </div>
                </div>

                <form @submit.prevent="submitScan"
                      novalidate
                      :aria-busy="isScanning.toString()"
                      class="space-y-5">
                    <div>
                        <label for="scan-url" class="block text-sm font-medium text-ink">
                            Alamat URL Halaman Situs
                        </label>
                        <input id="scan-url"
                               name="url"
                               type="url"
                               x-model="url"
                               :disabled="isScanning"
                               required
                               autocomplete="url"
                               placeholder="https://balikpapan.go.id"
                               :aria-invalid="errorMessage !== '' ? 'true' : null"
                               :aria-describedby="errorMessage !== '' ? 'bantuan-url-publik galat-url-publik' : 'bantuan-url-publik'"
                               class="mt-1.5 block w-full min-h-[44px] bg-paper text-ink placeholder:text-mid-gray border border-control rounded-control px-3.5 py-2.5 text-sm focus:border-ink focus:ring-1 focus:ring-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:bg-canvas disabled:text-mid-gray">
                        <p id="bantuan-url-publik" class="mt-1.5 text-xs text-mid-gray">
                            Masukkan alamat lengkap berawalan <code class="font-mono text-ink">https://</code> atau <code class="font-mono text-ink">http://</code>. Alamat lokal dan jaringan privat ditolak otomatis demi keamanan.
                        </p>
                    </div>

                    <fieldset class="space-y-2">
                        <legend class="text-sm font-medium text-ink">
                            Pilihan Perangkat Pengujian
                        </legend>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <label for="strategi-mobile"
                                   :class="strategy === 'mobile' ? 'border-ink bg-surface-alt' : 'border-hairline bg-paper hover:bg-canvas'"
                                   class="min-h-[44px] flex items-start gap-3 p-3.5 border rounded-control transition focus-within:ring-2 focus-within:ring-ink focus-within:ring-offset-2">
                                <input id="strategi-mobile"
                                       type="radio"
                                       name="strategy"
                                       value="mobile"
                                       x-model="strategy"
                                       :disabled="isScanning"
                                       class="mt-0.5 border-control text-ink focus:ring-ink">
                                <span class="min-w-0">
                                    <span class="flex items-center gap-1.5 text-sm font-semibold text-ink">
                                        <svg class="w-4 h-4 text-mid-gray shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                                        </svg>
                                        <span>Seluler</span>
                                    </span>
                                    <span class="block mt-0.5 text-xs text-mid-gray">
                                        Simulasi layar ponsel dan jaringan seluler warga.
                                    </span>
                                </span>
                            </label>

                            <label for="strategi-desktop"
                                   :class="strategy === 'desktop' ? 'border-ink bg-surface-alt' : 'border-hairline bg-paper hover:bg-canvas'"
                                   class="min-h-[44px] flex items-start gap-3 p-3.5 border rounded-control transition focus-within:ring-2 focus-within:ring-ink focus-within:ring-offset-2">
                                <input id="strategi-desktop"
                                       type="radio"
                                       name="strategy"
                                       value="desktop"
                                       x-model="strategy"
                                       :disabled="isScanning"
                                       class="mt-0.5 border-control text-ink focus:ring-ink">
                                <span class="min-w-0">
                                    <span class="flex items-center gap-1.5 text-sm font-semibold text-ink">
                                        <svg class="w-4 h-4 text-mid-gray shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25" />
                                        </svg>
                                        <span>Komputer</span>
                                    </span>
                                    <span class="block mt-0.5 text-xs text-mid-gray">
                                        Simulasi layar lebar dengan koneksi berkecepatan tetap.
                                    </span>
                                </span>
                            </label>
                        </div>
                    </fieldset>

                    <div class="pt-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <button type="submit"
                                :disabled="isScanning"
                                class="min-h-[44px] inline-flex items-center justify-center gap-2 bg-ink text-paper hover:bg-ink-soft rounded-control px-5 py-2.5 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:opacity-50">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                            <span x-text="isScanning ? 'Sedang Memindai Halaman...' : 'Mulai Pemindaian URL'">Mulai Pemindaian URL</span>
                        </button>

                        <span class="text-xs text-mid-gray">
                            Batas wajar: maksimal 5 pemindaian per 10 menit
                        </span>
                    </div>
                </form>

                <div x-show="isScanning"
                     x-cloak
                     class="bg-surface-alt border border-hairline rounded-card p-4 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <p class="text-sm font-semibold text-ink">
                            Menjalankan Audit Langsung di Google PageSpeed Insights
                        </p>
                        <p class="text-xs font-medium text-mid-gray tabular-nums">
                            Waktu berjalan: <span class="font-semibold text-ink" x-text="elapsedSeconds">0</span> detik
                        </p>
                    </div>
                    <p class="text-sm text-mid-gray leading-relaxed">
                        Pemindaian langsung umumnya memerlukan waktu <strong class="font-semibold text-ink">15 sampai 40 detik</strong> tergantung kecepatan server situs tujuan. Mohon jangan menutup atau memuat ulang halaman ini.
                    </p>
                    <div class="w-full bg-canvas border border-hairline rounded-control h-2.5 overflow-hidden"
                         role="progressbar"
                         aria-label="Estimasi kemajuan waktu pemindaian"
                         aria-valuemin="0"
                         aria-valuemax="100"
                         :aria-valuenow="progressPercent()">
                        <div class="bg-ink h-full transition-all duration-500"
                             :style="`width: ${progressPercent()}%`"></div>
                    </div>
                </div>
            </section>
        </div>

        <aside aria-labelledby="judul-cakupan-alat" class="lg:col-span-5 space-y-6">
            <section class="bg-paper border border-hairline rounded-card p-5 space-y-3">
                <h2 id="judul-cakupan-alat" class="text-base font-semibold text-ink tracking-tight">
                    Cakupan Pengukuran Otomatis vs Penelitian Penuh
                </h2>
                <p class="text-sm text-mid-gray leading-relaxed">
                    Pemindai publik ini mengambil data halaman tunggal secara instan melalui Google Lighthouse untuk pengecekan cepat di lapangan:
                </p>
                <dl class="space-y-2.5 pt-1 text-sm">
                    <div class="p-3 bg-surface-alt border border-hairline rounded-control">
                        <dt class="font-semibold text-ink">Performa &amp; Core Web Vitals</dt>
                        <dd class="mt-0.5 text-xs text-mid-gray leading-relaxed">
                            Mengukur LCP, FCP, CLS, TBT, dan Speed Index beserta daftar peluang optimasi waktu muat.
                        </dd>
                    </div>
                    <div class="p-3 bg-surface-alt border border-hairline rounded-control">
                        <dt class="font-semibold text-ink">Aksesibilitas Teknis (axe-core)</dt>
                        <dd class="mt-0.5 text-xs text-mid-gray leading-relaxed">
                            Mendeteksi pelanggaran WCAG terprogram seperti kontras teks, label formulir, dan struktur semantik HTML.
                        </dd>
                    </div>
                    <div class="p-3 bg-surface-alt border border-hairline rounded-control">
                        <dt class="font-semibold text-ink">Catatan Dimensi Usability</dt>
                        <dd class="mt-0.5 text-xs text-mid-gray leading-relaxed">
                            Skor Usability tidak dapat dihitung hanya dari URL karena membutuhkan responden manusia (SUS &amp; Heuristik Nielsen). Daftar periksa mandiri tersedia di halaman hasil.
                        </dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>

    <section aria-labelledby="judul-riwayat-sesi" class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-baseline sm:justify-between gap-1">
            <h2 id="judul-riwayat-sesi" class="text-lg font-semibold text-ink tracking-tight">
                Riwayat 5 Pemindaian Terakhir Sesi Ini
            </h2>
            <p class="text-xs text-mid-gray">
                Disimpan sementara pada sesi peramban Anda demi menjaga privasi
            </p>
        </div>

        @if ($recentScans->isEmpty())
            <div class="bg-paper border border-hairline rounded-card p-6 text-sm text-mid-gray">
                Belum ada riwayat pemindaian pada sesi peramban ini. Masukkan alamat URL publik pada formulir di atas untuk menghasilkan laporan evaluasi pertama Anda.
            </div>
        @else
            <div class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-cek-index-1">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-cek-index-1" class="sr-only">Daftar 5 pemindaian URL terakhir pada sesi peramban saat ini</caption>
                        <thead class="bg-surface-alt border-b border-hairline text-xs uppercase tracking-wider text-mid-gray">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-medium">Alamat URL</th>
                                <th scope="col" class="px-4 py-3 text-left font-medium">Perangkat</th>
                                <th scope="col" class="px-4 py-3 text-left font-medium">Status</th>
                                <th scope="col" class="px-4 py-3 text-right font-medium">Performa</th>
                                <th scope="col" class="px-4 py-3 text-right font-medium">Aksesibilitas</th>
                                <th scope="col" class="px-4 py-3 text-right font-medium">Waktu (WITA)</th>
                                <th scope="col" class="px-4 py-3 text-right font-medium">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @foreach ($recentScans as $item)
                                <tr class="hover:bg-surface-alt">
                                    <td class="px-4 py-3 text-ink font-medium max-w-xs sm:max-w-md break-all">
                                        {{ $item->url }}
                                    </td>
                                    <td class="px-4 py-3 text-mid-gray whitespace-nowrap">
                                        {{ $item->strategy === 'desktop' ? 'Komputer' : 'Seluler' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if ($item->isCompleted())
                                            <span class="inline-flex items-center gap-1.5 rounded-control border border-pass bg-pass-bg text-pass px-2.5 py-0.5 text-xs font-medium">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                </svg>
                                                <span>Selesai</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-control border border-fail bg-fail-bg text-fail px-2.5 py-0.5 text-xs font-medium">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                                <span>Gagal</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-ink tabular-nums whitespace-nowrap">
                                        {{ $item->performance_score ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-ink tabular-nums whitespace-nowrap">
                                        {{ $item->accessibility_score ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-xs text-mid-gray tabular-nums whitespace-nowrap">
                                        {{ $item->scanned_at?->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('cek.show', ['uuid' => $item->uuid]) }}"
                                           class="min-h-[44px] inline-flex items-center px-3 py-2 rounded-control border border-hairline bg-paper text-xs font-medium text-ink hover:bg-canvas transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                            Buka Hasil
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
</x-public-scanner-layout>
