<x-app-layout>
    <x-slot name="title">Simulasi Bobot</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Simulasi Sensitivitas Bobot IPP</h1>
                <p class="mt-1 text-sm text-mid-gray">
                    Uji sensitivitas peringkat Portal Utama (IPP Penuh 3 dimensi) secara langsung di peramban tanpa menyimpan perubahan ke basis data.
                </p>
            </div>
            @if ($snapshots->isNotEmpty())
                <form method="GET" action="{{ route('simulasi.index') }}" class="flex flex-wrap sm:flex-nowrap sm:shrink-0 items-center gap-2">
                    <label for="snapshot_id" class="text-xs font-semibold text-ink">Snapshot Dasar:</label>
                    <select id="snapshot_id" name="snapshot_id" class="rounded-control border-control text-sm text-ink">
                        @foreach ($snapshots as $snap)
                            <option value="{{ $snap->id }}" @selected($activeSnapshot && $activeSnapshot->id === $snap->id)>{{ $snap->nama }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control bg-brand text-paper hover:bg-brand-strong text-sm px-3 font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Tampilkan</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (! $activeSnapshot || count($portalUtamaData) === 0)
                <div class="bg-paper border border-hairline rounded-card p-6 text-sm text-ink">
                    Belum ada data Portal Utama (IPP Penuh) pada snapshot aktif untuk disimulasikan.
                    @if (Auth::user()->isPeneliti())
                        Buat snapshot terlebih dahulu melalui halaman <a href="{{ route('snapshot.index') }}" class="font-semibold text-brand underline underline-offset-4">Snapshot</a>.
                    @endif
                </div>
            @else
                <div x-data="deapuSimulation(@js($portalUtamaData))" class="space-y-6">
                    <!-- Kontrol Preset & 3 Slider Auto-Balance -->
                    <section aria-label="Pengaturan bobot simulasi IPP" class="bg-paper border border-hairline rounded-card p-6 space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline pb-4">
                            <div>
                                <h2 class="text-base font-semibold text-ink">Pilih Skenario Preset atau Geser Bobot (Langkah 5%)</h2>
                                <p class="text-xs text-mid-gray mt-0.5">
                                    Total ketiga bobot selalu terkunci tepat <strong>100%</strong>. Simulasi ini berjalan sepenuhnya di peramban Anda dan tidak mengubah snapshot tersimpan.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-control px-3 py-1 text-xs font-semibold bg-brand-soft text-brand"
                                  x-text="isExactEqual ? 'Mode: Setara Eksak (1/3 : 1/3 : 1/3)' : 'Total Bobot: ' + (sliders.wA + sliders.wP + sliders.wU) + '%'">
                            </span>
                        </div>

                        <!-- 4 Preset Wajib (PRD 4.4) -->
                        <div class="flex flex-wrap gap-2" role="group" aria-label="Preset skenario pembobotan">
                            <button type="button" @click="applyPreset('setara')"
                                    :aria-pressed="(activePreset === 'setara').toString()"
                                    :class="activePreset === 'setara' ? 'bg-brand text-paper border-brand' : 'bg-paper text-ink border-control hover:bg-surface-alt'"
                                    class="inline-flex min-h-[44px] items-center justify-center px-3.5 rounded-control border text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                Setara (1/3 : 1/3 : 1/3)
                            </button>
                            <button type="button" @click="applyPreset('dominan_aksesibilitas')"
                                    :aria-pressed="(activePreset === 'dominan_aksesibilitas').toString()"
                                    :class="activePreset === 'dominan_aksesibilitas' ? 'bg-brand text-paper border-brand' : 'bg-paper text-ink border-control hover:bg-surface-alt'"
                                    class="inline-flex min-h-[44px] items-center justify-center px-3.5 rounded-control border text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                Dominan Aksesibilitas (60 / 20 / 20)
                            </button>
                            <button type="button" @click="applyPreset('dominan_performa')"
                                    :aria-pressed="(activePreset === 'dominan_performa').toString()"
                                    :class="activePreset === 'dominan_performa' ? 'bg-brand text-paper border-brand' : 'bg-paper text-ink border-control hover:bg-surface-alt'"
                                    class="inline-flex min-h-[44px] items-center justify-center px-3.5 rounded-control border text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                Dominan Performa (20 / 60 / 20)
                            </button>
                            <button type="button" @click="applyPreset('dominan_usability')"
                                    :aria-pressed="(activePreset === 'dominan_usability').toString()"
                                    :class="activePreset === 'dominan_usability' ? 'bg-brand text-paper border-brand' : 'bg-paper text-ink border-control hover:bg-surface-alt'"
                                    class="inline-flex min-h-[44px] items-center justify-center px-3.5 rounded-control border text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                Dominan Usability (20 / 20 / 60)
                            </button>
                        </div>

                        <!-- 3 Slider Integer 0..100 Step 5 -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="space-y-2">
                                <div class="flex justify-between items-center">
                                    <label for="slider-wa" class="text-sm font-semibold text-ink">Bobot Aksesibilitas (wA)</label>
                                    <span class="text-sm font-semibold text-brand" x-text="isExactEqual ? '33,3% (1/3)' : sliders.wA + '%'"></span>
                                </div>
                                <input id="slider-wa"
                                       type="range"
                                       min="0"
                                       max="100"
                                       step="5"
                                       :aria-valuetext="weightText('wA')"
                                       :value="sliders.wA"
                                       @input="onSlide('wA', $event.target.value)"
                                       class="w-full accent-brand cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                            </div>

                            <div class="space-y-2">
                                <div class="flex justify-between items-center">
                                    <label for="slider-wp" class="text-sm font-semibold text-ink">Bobot Performa (wP)</label>
                                    <span class="text-sm font-semibold text-brand" x-text="isExactEqual ? '33,3% (1/3)' : sliders.wP + '%'"></span>
                                </div>
                                <input id="slider-wp"
                                       type="range"
                                       min="0"
                                       max="100"
                                       step="5"
                                       :aria-valuetext="weightText('wP')"
                                       :value="sliders.wP"
                                       @input="onSlide('wP', $event.target.value)"
                                       class="w-full accent-brand cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                            </div>

                            <div class="space-y-2">
                                <div class="flex justify-between items-center">
                                    <label for="slider-wu" class="text-sm font-semibold text-ink">Bobot Usability (wU)</label>
                                    <span class="text-sm font-semibold text-brand" x-text="isExactEqual ? '33,3% (1/3)' : sliders.wU + '%'"></span>
                                </div>
                                <input id="slider-wu"
                                       type="range"
                                       min="0"
                                       max="100"
                                       step="5"
                                       :aria-valuetext="weightText('wU')"
                                       :value="sliders.wU"
                                       @input="onSlide('wU', $event.target.value)"
                                       class="w-full accent-brand cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                            </div>
                        </div>

                        <p role="status" class="sr-only" x-text="announcement"></p>
                    </section>

                    <!-- Tabel Pergeseran Peringkat Langsung -->
                    <section aria-label="Tabel hasil simulasi pergeseran peringkat" class="bg-paper border border-hairline rounded-card overflow-hidden">
                        <div class="px-6 py-4 border-b border-hairline space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-base font-semibold text-ink">Hasil Simulasi Peringkat Portal Utama (Tanpa Muat Ulang)</h2>
                                <p class="text-xs text-mid-gray">Perubahan dihitung dari peringkat awal ke peringkat simulasi. Naik berarti prioritas perbaikan makin tinggi.</p>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                                <label for="saring-berubah" class="inline-flex min-h-[44px] items-center gap-2.5 text-sm font-medium text-ink">
                                    <input id="saring-berubah"
                                           type="checkbox"
                                           x-model="hanyaBerubah"
                                           class="h-4 w-4 rounded border-control text-brand focus:ring-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                    Hanya tampilkan yang berubah
                                </label>
                                <p class="text-xs text-mid-gray tabular-nums" x-text="ringkasanSaring()"></p>
                            </div>
                        </div>
                        <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-simulasi-index-1">
                            <table class="min-w-full divide-y divide-hairline text-sm">
                                <caption id="tabel-simulasi-index-1" class="sr-only">Tabel hasil simulasi bobot IPP dan pergeseran peringkat portal utama</caption>
                                <thead class="bg-surface-alt">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-center font-semibold text-ink">Peringkat Simulasi</th>
                                        <th scope="col" class="px-4 py-3 text-center font-semibold text-ink">Awal</th>
                                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Perubahan</th>
                                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Portal Utama</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">IA</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">IP</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">IU</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">IPP Awal</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">IPP Simulasi</th>
                                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Tingkatan Simulasi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-hairline bg-paper">
                                    <template x-for="row in barisTampil" :key="row.website_id">
                                        <tr :class="kelasBaris(row.delta_peringkat)">
                                            <td class="px-4 py-3 text-center font-semibold text-brand" x-text="'#' + row.peringkat_simulasi"></td>
                                            <td class="px-4 py-3 text-center text-mid-gray" x-text="'#' + row.peringkat_awal"></td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="inline-flex items-center gap-1 rounded-control border bg-paper px-2 py-0.5 text-xs font-semibold tabular-nums"
                                                      :class="row.delta_peringkat > 0 ? 'text-warning border-warning' : (row.delta_peringkat < 0 ? 'text-pass border-pass' : 'text-mid-gray border-hairline')">
                                                    <svg x-show="row.delta_peringkat > 0" aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 13V3M3.5 7.5 8 3l4.5 4.5"/></svg>
                                                    <svg x-show="row.delta_peringkat < 0" aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3v10M3.5 8.5 8 13l4.5-4.5"/></svg>
                                                    <span x-text="deltaText(row.delta_peringkat)"></span>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <a :href="row.detail_url" class="font-semibold text-brand underline underline-offset-4 hover:text-brand-strong" x-text="row.nama"></a>
                                                <div class="text-xs text-mid-gray" x-text="row.wilayah + ', ' + row.url"></div>
                                            </td>
                                            <td class="px-4 py-3 text-right text-ink" x-text="format(row.ia)"></td>
                                            <td class="px-4 py-3 text-right text-ink" x-text="format(row.ip)"></td>
                                            <td class="px-4 py-3 text-right text-ink" x-text="format(row.iu)"></td>
                                            <td class="px-4 py-3 text-right text-mid-gray" x-text="format(row.ipp_awal)"></td>
                                            <td class="px-4 py-3 text-right font-semibold text-ink" x-text="row.ipp_simulasi_formatted"></td>
                                            <td class="px-4 py-3">
                                                <span class="inline-flex items-center rounded-control border px-2.5 py-0.5 text-xs font-semibold"
                                                      :class="tierClass(row.tingkatan_simulasi)"
                                                      x-text="'Tingkatan ' + row.tingkatan_simulasi + ': ' + row.label_tingkatan_simulasi">
                                                </span>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="barisTampil.length === 0" x-cloak>
                                        <td colspan="10" class="px-4 py-6 text-center text-sm text-mid-gray">Tidak ada portal yang berubah peringkat pada bobot ini.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    @if ($perangkatDaerahCount > 0)
                        <p class="text-xs text-mid-gray">
                            Catatan: Sebanyak <strong>{{ $perangkatDaerahCount }}</strong> situs Perangkat Daerah menggunakan rumus <strong>IPP Teknis (0,5 Aksesibilitas + 0,5 Performa)</strong> tanpa dimensi Usability sehingga tidak termasuk pada simulasi 3 bobot di atas.
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
