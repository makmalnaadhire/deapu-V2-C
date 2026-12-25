@php
    use App\Support\NumberFormatter;
@endphp

<x-app-layout>
    <x-slot name="title">Peringkat Prioritas</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">Peringkat &amp; Tingkatan Prioritas Perbaikan</h1>
                <p class="mt-1 text-sm text-slate-700">
                    Peringkat dipisahkan menjadi dua kelompok: <strong>Portal Utama (IPP Penuh 3 Dimensi)</strong> dan <strong>Perangkat Daerah (IPP Teknis 2 Dimensi)</strong> menggunakan metode Tertil.
                </p>
            </div>
            <a href="{{ route('simulasi.index', array_filter(['snapshot_id' => $activeSnapshot?->id])) }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-blue-800 rounded-md font-semibold text-sm text-white hover:bg-blue-900">
                Buka Simulasi Bobot
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filter & Pemilih Snapshot -->
            <section aria-label="Filter peringkat prioritas" class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm">
                <form method="GET" action="{{ route('prioritas.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <div>
                        <label for="snapshot_id" class="block text-sm font-semibold text-slate-800">Snapshot Aktif</label>
                        <select id="snapshot_id" name="snapshot_id" class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                            @forelse ($snapshots as $snap)
                                <option value="{{ $snap->id }}" @selected($activeSnapshot && $activeSnapshot->id === $snap->id)>{{ $snap->nama }}</option>
                            @empty
                                <option value="">Belum ada snapshot</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label for="region_id" class="block text-sm font-semibold text-slate-800">Wilayah</label>
                        <select id="region_id" name="region_id" class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                            <option value="">Semua Wilayah</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" @selected($filterRegionId === $region->id)>{{ $region->kode }}: {{ $region->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tingkatan" class="block text-sm font-semibold text-slate-800">Tingkatan</label>
                        <select id="tingkatan" name="tingkatan" class="mt-1 block w-full rounded-md border-control text-sm text-slate-900">
                            <option value="">Semua Tingkatan</option>
                            <option value="1" @selected($filterTingkatan === 1)>Tingkatan 1: Sangat Mendesak</option>
                            <option value="2" @selected($filterTingkatan === 2)>Tingkatan 2: Menengah</option>
                            <option value="3" @selected($filterTingkatan === 3)>Tingkatan 3: Pemeliharaan</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm font-semibold rounded-md hover:bg-slate-900">Terapkan</button>
                        <a href="{{ route('prioritas.index') }}" class="px-4 py-2 border border-slate-400 text-slate-800 text-sm font-semibold rounded-md hover:bg-slate-50">Atur Ulang</a>
                    </div>
                </form>
            </section>

            <!-- Pemisahan 2 Tab/Kelompok Wajib (PRD 1.2) -->
            {{-- Pola tab APG: tabindex bergilir, panah kiri/kanan, Home, End (WCAG 2.1.1, 4.1.2) --}}
            <div x-data="{
                    tab: @js($activeTab),
                    urutan: ['portal_utama', 'perangkat_daerah'],
                    pindah(event) {
                        const i = this.urutan.indexOf(this.tab);
                        const n = this.urutan.length;
                        const tujuan = { ArrowRight: (i + 1) % n, ArrowLeft: (i - 1 + n) % n, Home: 0, End: n - 1 }[event.key];
                        if (tujuan === undefined) return;
                        event.preventDefault();
                        this.tab = this.urutan[tujuan];
                        this.$nextTick(() => document.getElementById('tab-' + this.tab.replace('_', '-')).focus());
                    },
                 }"
                 class="space-y-4">
                <div role="tablist" aria-label="Kelompok peringkat prioritas" @keydown="pindah($event)" class="bg-white border border-slate-200 rounded-lg p-2 shadow-sm flex flex-wrap gap-2">
                    <button type="button"
                            role="tab"
                            id="tab-portal-utama"
                            aria-controls="panel-portal-utama"
                            :aria-selected="(tab === 'portal_utama').toString()"
                            :tabindex="tab === 'portal_utama' ? 0 : -1"
                            @click="tab = 'portal_utama'"
                            :class="tab === 'portal_utama' ? 'bg-blue-800 text-white' : 'text-slate-800 hover:bg-slate-100'"
                            class="px-4 py-2 rounded-md text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                        Kelompok A: Portal Utama, IPP Penuh ({{ $portalUtamaScores->count() }})
                    </button>
                    <button type="button"
                            role="tab"
                            id="tab-perangkat-daerah"
                            aria-controls="panel-perangkat-daerah"
                            :aria-selected="(tab === 'perangkat_daerah').toString()"
                            :tabindex="tab === 'perangkat_daerah' ? 0 : -1"
                            @click="tab = 'perangkat_daerah'"
                            :class="tab === 'perangkat_daerah' ? 'bg-blue-800 text-white' : 'text-slate-800 hover:bg-slate-100'"
                            class="px-4 py-2 rounded-md text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                        Kelompok B: Perangkat Daerah, IPP Teknis ({{ $perangkatDaerahScores->count() }})
                    </button>
                </div>

                <!-- Panel A: Portal Utama (IPP Penuh) -->
                <section id="panel-portal-utama"
                         role="tabpanel"
                         tabindex="0"
                         aria-labelledby="tab-portal-utama"
                         x-show="tab === 'portal_utama'"
                         class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                    <div class="px-5 py-4 border-b border-slate-200">
                        <h2 class="text-base font-bold text-slate-900">Kelompok A: Portal Utama (IPP Penuh, 3 Dimensi: IA, IP, IU)</h2>
                        <p class="text-xs text-slate-700 mt-0.5">Bobot baku setara pecahan eksak 1/3 : 1/3 : 1/3. Diurutkan menurun berdasarkan IPP.</p>
                    </div>
                    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-prioritas-index-1">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption id="tabel-prioritas-index-1" class="sr-only">Tabel peringkat prioritas kelompok Portal Utama berdasarkan IPP Penuh</caption>
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-center font-semibold text-slate-800">Peringkat</th>
                                    <th scope="col" class="sticky left-0 z-10 bg-slate-50 shadow-[inset_-1px_0_0_var(--color-hairline)] px-4 py-3 text-left font-semibold text-slate-800">Portal &amp; Wilayah</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Masalah/Hal (x)</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">IA</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">IP</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">IU</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">IPP Penuh</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Tingkatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @forelse ($portalUtamaScores as $score)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 text-center font-bold text-slate-900">#{{ $score->peringkat }}</td>
                                        <th scope="row" class="sticky left-0 z-10 bg-paper shadow-[inset_-1px_0_0_var(--color-hairline)] min-w-[11rem] px-4 py-3 text-left font-normal break-words">
                                            <a href="{{ route('situs.show', ['website' => $score->website_id, 'snapshot_id' => $activeSnapshot?->id]) }}" class="font-semibold text-blue-800 underline hover:text-blue-950">
                                                {{ $score->website->institution->nama }}
                                            </a>
                                            <div class="text-xs text-slate-700">{{ $score->website->institution->region->kode }}, {{ $score->website->url }}</div>
                                        </th>
                                        <td class="px-4 py-3 text-right text-slate-800">{{ NumberFormatter::format($score->nilai_akses_mentah) }}</td>
                                        <td class="px-4 py-3 text-right text-slate-900">{{ NumberFormatter::format($score->ia) }}</td>
                                        <td class="px-4 py-3 text-right text-slate-900">{{ NumberFormatter::format($score->ip) }}</td>
                                        <td class="px-4 py-3 text-right text-slate-900">{{ NumberFormatter::format($score->iu) }}</td>
                                        <td class="px-4 py-3 text-right font-bold text-slate-900">{{ NumberFormatter::format($score->ipp) }}</td>
                                        <td class="px-4 py-3"><x-badge-tier :tingkatan="$score->tingkatan" /></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-4 py-6 text-center text-slate-700">Belum ada data peringkat Portal Utama pada snapshot/filter ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Panel B: Perangkat Daerah (IPP Teknis) -->
                <section id="panel-perangkat-daerah"
                         role="tabpanel"
                         tabindex="0"
                         aria-labelledby="tab-perangkat-daerah"
                         x-show="tab === 'perangkat_daerah'"
                         x-cloak
                         class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                    <div class="px-5 py-4 border-b border-slate-200">
                        <h2 class="text-base font-bold text-slate-900">Kelompok B: Perangkat Daerah (IPP Teknis, 2 Dimensi: IA &amp; IP)</h2>
                        <p class="text-xs text-slate-700 mt-0.5">Menggunakan rumus IPP Teknis = 0,5 × (100 − IA) + 0,5 × (100 − IP) untuk situs tidak disurvei.</p>
                    </div>
                    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-prioritas-index-2">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption id="tabel-prioritas-index-2" class="sr-only">Tabel peringkat prioritas kelompok Perangkat Daerah berdasarkan IPP Teknis</caption>
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-center font-semibold text-slate-800">Peringkat</th>
                                    <th scope="col" class="sticky left-0 z-10 bg-slate-50 shadow-[inset_-1px_0_0_var(--color-hairline)] px-4 py-3 text-left font-semibold text-slate-800">Instansi &amp; Wilayah</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Masalah/Hal (x)</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">IA</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">IP</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">IPP Teknis</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Tingkatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @forelse ($perangkatDaerahScores as $score)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 text-center font-bold text-slate-900">#{{ $score->peringkat }}</td>
                                        <th scope="row" class="sticky left-0 z-10 bg-paper shadow-[inset_-1px_0_0_var(--color-hairline)] min-w-[11rem] px-4 py-3 text-left font-normal break-words">
                                            <a href="{{ route('situs.show', ['website' => $score->website_id, 'snapshot_id' => $activeSnapshot?->id]) }}" class="font-semibold text-blue-800 underline hover:text-blue-950">
                                                {{ $score->website->institution->nama }}
                                            </a>
                                            <div class="text-xs text-slate-700">{{ $score->website->institution->region->kode }}, {{ $score->website->url }}</div>
                                        </th>
                                        <td class="px-4 py-3 text-right text-slate-800">{{ NumberFormatter::format($score->nilai_akses_mentah) }}</td>
                                        <td class="px-4 py-3 text-right text-slate-900">{{ NumberFormatter::format($score->ia) }}</td>
                                        <td class="px-4 py-3 text-right text-slate-900">{{ NumberFormatter::format($score->ip) }}</td>
                                        <td class="px-4 py-3 text-right font-bold text-slate-900">{{ NumberFormatter::format($score->ipp) }}</td>
                                        <td class="px-4 py-3"><x-badge-tier :tingkatan="$score->tingkatan" /></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-slate-700">Belum ada data peringkat Perangkat Daerah pada snapshot/filter ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <x-situs-tidak-diperingkat :pesan="$pesanTidakDiperingkat" />

            @if ($failedWebsites->isNotEmpty())
                <section aria-label="Daftar situs gagal dimuat" class="bg-white border border-red-200 rounded-lg shadow-sm overflow-hidden">
                    <div class="px-5 py-3 bg-red-50 border-b border-red-200">
                        <h2 class="text-sm font-bold text-red-900">Situs Gagal Dimuat ({{ $failedWebsites->count() }}): Dikecualikan dari Peringkat</h2>
                    </div>
                    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-prioritas-index-3">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption id="tabel-prioritas-index-3" class="sr-only">Daftar situs berstatus gagal dimuat</caption>
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="sticky left-0 z-10 bg-slate-50 shadow-[inset_-1px_0_0_var(--color-hairline)] px-4 py-2 text-left font-semibold text-slate-800">Instansi &amp; Wilayah</th>
                                    <th scope="col" class="px-4 py-2 text-left font-semibold text-slate-800">URL</th>
                                    <th scope="col" class="px-4 py-2 text-left font-semibold text-slate-800">Alasan Status</th>
                                    <th scope="col" class="px-4 py-2 text-left font-semibold text-slate-800">Tanggal Cek</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($failedWebsites as $failed)
                                    <tr>
                                        <th scope="row" class="sticky left-0 z-10 bg-paper shadow-[inset_-1px_0_0_var(--color-hairline)] min-w-[11rem] px-4 py-2 text-left font-medium text-slate-900">{{ $failed->institution->region->kode }}: {{ $failed->institution->nama }}</th>
                                        <td class="px-4 py-2"><a href="{{ route('situs.show', $failed) }}" class="text-blue-800 underline">{{ $failed->url }}</a></td>
                                        <td class="px-4 py-2 text-red-800">{{ $failed->alasan_status ?? '-' }}</td>
                                        <td class="px-4 py-2 text-slate-800">{{ optional($failed->tanggal_cek)->format('d/m/Y') ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
