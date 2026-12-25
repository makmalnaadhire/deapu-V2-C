@php
    use App\Support\NumberFormatter;
@endphp

<x-app-layout>
    <x-slot name="title">Dasbor</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Dasbor Komparatif Evaluasi DEAPU</h1>
                <p class="mt-1 text-sm text-mid-gray">
                    @if ($activeSnapshot)
                        Snapshot aktif: <strong class="font-semibold text-ink">{{ $activeSnapshot->nama }}</strong> (<span class="tabular-nums">{{ $activeSnapshot->created_at->format('d/m/Y H:i') }}</span>)
                    @else
                        Belum ada snapshot evaluasi tersimpan.
                    @endif
                </p>
            </div>
            @if (Auth::user()->isPeneliti())
                <a href="{{ route('snapshot.index') }}"
                   class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-4 bg-brand text-paper hover:bg-brand-strong rounded-control text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                    Kelola Snapshot
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Pemilih Snapshot & Filter -->
            <section aria-label="Filter dan pemilih snapshot dasbor" class="bg-paper border border-hairline rounded-card p-5">
                <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto] gap-4 items-end">
                    <div>
                        <label for="snapshot_id" class="block text-sm font-medium text-ink">Snapshot Aktif</label>
                        <select id="snapshot_id" name="snapshot_id" class="min-h-[44px] mt-1.5 block w-full bg-paper text-ink border border-control rounded-control px-3 py-2 text-sm focus:border-brand focus:ring-1 focus:ring-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            @forelse ($snapshots as $snap)
                                <option value="{{ $snap->id }}" @selected($activeSnapshot && $activeSnapshot->id === $snap->id)>
                                    {{ $snap->nama }}
                                </option>
                            @empty
                                <option value="">Belum ada snapshot</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label for="region_id" class="block text-sm font-medium text-ink">Wilayah</label>
                        <select id="region_id" name="region_id" class="min-h-[44px] mt-1.5 block w-full bg-paper text-ink border border-control rounded-control px-3 py-2 text-sm focus:border-brand focus:ring-1 focus:ring-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            <option value="">Semua 4 Wilayah</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" @selected($filterRegionId === $region->id)>{{ $region->kode }}: {{ $region->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenis" class="block text-sm font-medium text-ink">Jenis Situs</label>
                        <select id="jenis" name="jenis" class="min-h-[44px] mt-1.5 block w-full bg-paper text-ink border border-control rounded-control px-3 py-2 text-sm focus:border-brand focus:ring-1 focus:ring-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            <option value="">Semua Jenis</option>
                            <option value="portal_utama" @selected($filterJenis === 'portal_utama')>Portal Utama (IPP Penuh)</option>
                            <option value="perangkat_daerah" @selected($filterJenis === 'perangkat_daerah')>Perangkat Daerah (IPP Teknis)</option>
                        </select>
                    </div>
                    <div>
                        <label for="tingkatan" class="block text-sm font-medium text-ink">Tingkatan Prioritas</label>
                        <select id="tingkatan" name="tingkatan" class="min-h-[44px] mt-1.5 block w-full bg-paper text-ink border border-control rounded-control px-3 py-2 text-sm focus:border-brand focus:ring-1 focus:ring-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            <option value="">Semua Tingkatan</option>
                            <option value="1" @selected($filterTingkatan === 1)>Tingkatan 1: Sangat Mendesak</option>
                            <option value="2" @selected($filterTingkatan === 2)>Tingkatan 2: Menengah</option>
                            <option value="3" @selected($filterTingkatan === 3)>Tingkatan 3: Pemeliharaan</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap px-4 bg-brand text-paper hover:bg-brand-strong rounded-control text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            Terapkan
                        </button>
                        <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap px-4 bg-paper text-ink border border-hairline hover:bg-canvas rounded-control text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            Atur Ulang
                        </a>
                    </div>
                </form>
            </section>

            <!-- Kartu Ringkas -->
            <section aria-label="Ringkasan indikator utama" class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="col-span-2 sm:col-span-1 bg-paper border border-hairline rounded-card p-5">
                    <p class="text-xs font-medium text-mid-gray">Situs Aktif / Gagal Dimuat</p>
                    <p class="mt-2 flex flex-wrap items-baseline gap-2">
                        <span class="text-3xl font-semibold text-ink tracking-tight tabular-nums">{{ $activeWebsitesCount }}</span>
                        <span class="inline-flex items-center gap-1 rounded-control border px-2 py-0.5 text-xs font-medium tabular-nums {{ $failedWebsites->count() > 0 ? 'bg-fail-bg text-fail border-fail' : 'bg-pass-bg text-pass border-pass' }}">
                            @if ($failedWebsites->count() > 0)
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                </svg>
                            @else
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            @endif
                            <span>/ {{ $failedWebsites->count() }} gagal</span>
                        </span>
                    </p>
                </div>
                <div class="bg-paper border border-hairline rounded-card p-5">
                    <p class="text-xs font-medium text-mid-gray">Rata-Rata IA</p>
                    <p class="mt-2 text-3xl font-semibold text-ink tracking-tight tabular-nums">{{ NumberFormatter::format($avgIA) }}</p>
                    <x-mistar-skor :nilai="$avgIA" class="mt-2" />
                    <p class="mt-1 text-xs text-mid-gray">Indeks Aksesibilitas</p>
                </div>
                <div class="bg-paper border border-hairline rounded-card p-5">
                    <p class="text-xs font-medium text-mid-gray">Rata-Rata IP</p>
                    <p class="mt-2 text-3xl font-semibold text-ink tracking-tight tabular-nums">{{ NumberFormatter::format($avgIP) }}</p>
                    <x-mistar-skor :nilai="$avgIP" class="mt-2" />
                    <p class="mt-1 text-xs text-mid-gray">Indeks Performa</p>
                </div>
                <div class="bg-paper border border-hairline rounded-card p-5">
                    <p class="text-xs font-medium text-mid-gray">Rata-Rata IU</p>
                    <p class="mt-2 text-3xl font-semibold text-ink tracking-tight tabular-nums">{{ NumberFormatter::format($avgIU) }}</p>
                    <x-mistar-skor :nilai="$avgIU" class="mt-2" />
                    <p class="mt-1 text-xs text-mid-gray">Portal Utama Disurvei</p>
                </div>
                <div class="bg-paper border border-hairline rounded-card p-5">
                    <p class="text-xs font-medium text-mid-gray">Distribusi Tingkatan</p>
                    <div class="mt-2 flex flex-wrap gap-1.5 text-xs font-medium tabular-nums">
                        <span class="inline-flex items-center gap-1 rounded-control border border-fail bg-fail-bg text-fail px-2 py-0.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                            <span aria-hidden="true">T1: {{ $tierDistribution[1] }}</span>
                            <span class="sr-only">Tingkatan 1 Sangat Mendesak: {{ $tierDistribution[1] }} situs</span>
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-control border border-warning bg-warning-bg text-warning px-2 py-0.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                            <span aria-hidden="true">T2: {{ $tierDistribution[2] }}</span>
                            <span class="sr-only">Tingkatan 2 Menengah: {{ $tierDistribution[2] }} situs</span>
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-control border border-pass bg-pass-bg text-pass px-2 py-0.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span aria-hidden="true">T3: {{ $tierDistribution[3] }}</span>
                            <span class="sr-only">Tingkatan 3 Pemeliharaan: {{ $tierDistribution[3] }} situs</span>
                        </span>
                    </div>
                </div>
            </section>

            @if (! $activeSnapshot)
                <div class="bg-paper border border-hairline rounded-card p-6 text-sm text-ink leading-relaxed">
                    Belum ada snapshot penilaian.
                    @if (Auth::user()->isPeneliti())
                        Buka halaman <a href="{{ route('snapshot.index') }}" class="font-medium text-brand underline underline-offset-4 hover:text-brand-strong rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Snapshot</a> dan klik <strong class="font-semibold">Hitung Ulang &amp; Simpan Snapshot</strong> untuk menghasilkan grafik dan peringkat.
                    @else
                        Hubungi Peneliti untuk membuat snapshot evaluasi terlebih dahulu.
                    @endif
                </div>
            @else
                <x-snapshot-warnings :warnings="$activeSnapshot->catatan_peringatan" title="Catatan Snapshot" ringkas />

                <!-- Grafik 1: Batang Peringkat IPP, terpisah per kelompok karena rumus IPP-nya berbeda (PRD 1.2) -->
                @foreach ([
                    [
                        'id' => 'chart-ipp-ranking',
                        'kelompok' => 'Portal Utama',
                        'judul' => 'Peringkat IPP Penuh: Portal Utama',
                        'keterangan' => 'Dihitung dari IA, IP, dan IU. Semakin tinggi nilainya, semakin mendesak perbaikannya. T1 Sangat Mendesak, T2 Menengah, T3 Pemeliharaan.',
                        'tinggi' => 'h-64',
                        'baris' => $ippPenuhChartRows,
                    ],
                    [
                        'id' => 'chart-ipp-ranking-teknis',
                        'kelompok' => 'Perangkat Daerah',
                        'judul' => 'Peringkat IPP Teknis: Perangkat Daerah',
                        'keterangan' => 'Dihitung dari IA dan IP saja, sehingga tidak sebanding langsung dengan IPP Penuh. T1 Sangat Mendesak, T2 Menengah, T3 Pemeliharaan.',
                        'tinggi' => 'h-80',
                        'baris' => $ippTeknisChartRows,
                    ],
                ] as $grafik)
                    @if ($grafik['baris'] === [])
                        <p class="bg-paper border border-hairline rounded-card p-5 text-sm text-ink">Tidak ada {{ $grafik['kelompok'] }} yang diperingkat untuk saringan ini.</p>
                    @else
                        <x-accessible-chart
                            id="{{ $grafik['id'] }}"
                            :title="$grafik['judul']"
                            :subtitle="$grafik['keterangan']"
                            :heightClass="$grafik['tinggi']"
                        >
                            <table class="min-w-full divide-y divide-hairline text-sm">
                                <caption class="px-4 py-2.5 text-left text-xs font-medium text-mid-gray bg-surface-alt border-b border-hairline">
                                    Tabel data alternatif Grafik Peringkat IPP {{ $grafik['kelompok'] }} ({{ $activeSnapshot->nama }})
                                </caption>
                                <thead class="bg-surface-alt border-b border-hairline text-xs text-mid-gray">
                                    <tr>
                                        <th scope="col" class="px-4 py-2.5 text-left font-medium">Instansi / Situs</th>
                                        <th scope="col" class="px-4 py-2.5 text-left font-medium">Wilayah</th>
                                        <th scope="col" class="px-4 py-2.5 text-left font-medium">Kelompok</th>
                                        <th scope="col" class="px-4 py-2.5 text-right font-medium">IPP</th>
                                        <th scope="col" class="px-4 py-2.5 text-left font-medium">Tingkatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-hairline bg-paper text-ink">
                                    @foreach ($grafik['baris'] as $row)
                                        <tr class="hover:bg-surface-alt transition">
                                            <th scope="row" class="px-4 py-2.5 text-left font-medium text-ink">
                                                <a href="{{ route('situs.show', ['website' => $row['website_id'], 'snapshot_id' => $activeSnapshot->id]) }}" class="text-brand underline underline-offset-4 hover:text-brand-strong rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                                    {{ $row['label'] }}
                                                </a>
                                            </th>
                                            <td class="px-4 py-2.5 text-mid-gray">{{ $row['wilayah'] }}</td>
                                            <td class="px-4 py-2.5 text-mid-gray">{{ $row['jenis_ipp'] }}</td>
                                            <td class="px-4 py-2.5 text-right font-semibold text-ink tabular-nums">{{ $row['ipp_formatted'] }}</td>
                                            <td class="px-4 py-2.5"><x-badge-tier :tingkatan="$row['tingkatan']" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </x-accessible-chart>
                    @endif
                @endforeach

                <div class="space-y-6">
                    <!-- Grafik 2: Perbandingan per 4 Wilayah -->
                    <x-accessible-chart
                        id="chart-wilayah"
                        title="Perbandingan Rata-Rata Indeks per 4 Wilayah Penyangga IKN"
                        subtitle="Rata-rata IA, IP, IU (portal disurvei), dan IPP pada PPU, KUKAR, BPN, dan SMD."
                    >
                        <table class="min-w-full divide-y divide-hairline text-sm">
                            <caption class="px-4 py-2.5 text-left text-xs font-medium text-mid-gray bg-surface-alt border-b border-hairline">
                                Tabel data alternatif Perbandingan Indeks per 4 Wilayah
                            </caption>
                            <thead class="bg-surface-alt border-b border-hairline text-xs text-mid-gray">
                                <tr>
                                    <th scope="col" class="px-3 py-2.5 text-left font-medium">Wilayah</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Situs</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">IA</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">IP</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">IU</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">IPP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline bg-paper text-ink">
                                @foreach ($regionComparisonRows as $rRow)
                                    <tr class="hover:bg-surface-alt transition">
                                        <th scope="row" class="px-3 py-2.5 text-left font-medium text-ink">{{ $rRow['kode'] }}: {{ $rRow['nama'] }}</th>
                                        <td class="px-3 py-2.5 text-right text-mid-gray tabular-nums">{{ $rRow['jumlah_situs'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-ink tabular-nums">{{ $rRow['ia_formatted'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-ink tabular-nums">{{ $rRow['ip_formatted'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-ink tabular-nums">{{ $rRow['iu_formatted'] }}</td>
                                        <td class="px-3 py-2.5 text-right font-semibold text-ink tabular-nums">{{ $rRow['ipp_formatted'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </x-accessible-chart>

                    <!-- Grafik 3: Perbandingan Performa Seluler vs Komputer -->
                    <x-accessible-chart
                        id="chart-lighthouse-device"
                        title="Perbandingan Performa Seluler vs Komputer (Lighthouse)"
                        subtitle="Rata-rata median skor Lighthouse perangkat seluler dan komputer per situs."
                    >
                        <table class="min-w-full divide-y divide-hairline text-sm">
                            <caption class="px-4 py-2.5 text-left text-xs font-medium text-mid-gray bg-surface-alt border-b border-hairline">
                                Tabel data alternatif Perbandingan Performa Seluler vs Komputer
                            </caption>
                            <thead class="bg-surface-alt border-b border-hairline text-xs text-mid-gray">
                                <tr>
                                    <th scope="col" class="px-3 py-2.5 text-left font-medium">Instansi / Situs</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Seluler</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Komputer</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">IP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline bg-paper text-ink">
                                @forelse ($devicePerformanceRows as $dRow)
                                    <tr class="hover:bg-surface-alt transition">
                                        <th scope="row" class="px-3 py-2.5 text-left font-medium text-ink">{{ $dRow['label'] }}</th>
                                        <td class="px-3 py-2.5 text-right text-ink tabular-nums">{{ $dRow['seluler_formatted'] }}</td>
                                        <td class="px-3 py-2.5 text-right text-ink tabular-nums">{{ $dRow['komputer_formatted'] }}</td>
                                        <td class="px-3 py-2.5 text-right font-semibold text-ink tabular-nums">{{ $dRow['ip_formatted'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-3 py-4 text-center text-mid-gray">Belum ada data performa sesuai filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-accessible-chart>
                </div>

                @if ($failedWebsites->isNotEmpty())
                    <section aria-label="Situs gagal dimuat yang dikecualikan" class="bg-paper border border-fail rounded-card p-5">
                        <h2 class="inline-flex items-center gap-2 text-sm font-semibold text-fail">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                            <span>Situs Gagal Dimuat (Dikecualikan dari Min–Max IA &amp; Peringkat)</span>
                        </h2>
                        <ul class="mt-3 list-disc list-inside text-sm text-ink leading-relaxed space-y-1.5">
                            @foreach ($failedWebsites as $failed)
                                <li>
                                    <a href="{{ route('situs.show', $failed) }}" class="font-medium text-brand underline underline-offset-4 hover:text-brand-strong rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">{{ $failed->url }}</a>
                                    <span class="text-mid-gray">({{ $failed->institution->region->kode }}: {{ $failed->institution->nama }}):</span>
                                    <span class="font-medium text-fail">{{ $failed->alasan_status ?? 'Tidak dapat diakses saat pengujian.' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <script>
                    window.__DEAPU_DASHBOARD_CHARTS__ = {
                        ippPenuh: @json($ippPenuhChartRows),
                        ippTeknis: @json($ippTeknisChartRows),
                        regions: @json($regionComparisonRows),
                        devices: @json($devicePerformanceRows)
                    };
                </script>
            @endif
        </div>
    </div>
</x-app-layout>
