@php
    use App\Support\NumberFormatter;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">Dasbor Komparatif Evaluasi DEAPU</h1>
                <p class="mt-1 text-sm text-slate-700">
                    @if ($activeSnapshot)
                        Snapshot aktif: <strong class="text-slate-900">{{ $activeSnapshot->nama }}</strong> ({{ $activeSnapshot->created_at->format('d/m/Y H:i') }})
                    @else
                        Belum ada snapshot evaluasi tersimpan.
                    @endif
                </p>
            </div>
            @if (Auth::user()->isPeneliti())
                <a href="{{ route('snapshot.index') }}"
                   class="inline-flex items-center justify-center px-4 py-2 bg-blue-800 rounded-md font-semibold text-sm text-white hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                    Kelola Snapshot
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Pemilih Snapshot & Filter -->
            <section aria-label="Filter dan pemilih snapshot dasbor" class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm">
                <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                    <div>
                        <label for="snapshot_id" class="block text-sm font-semibold text-slate-800">Snapshot Aktif</label>
                        <select id="snapshot_id" name="snapshot_id" class="mt-1 block w-full rounded-md border-slate-400 text-sm text-slate-900">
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
                        <label for="region_id" class="block text-sm font-semibold text-slate-800">Wilayah</label>
                        <select id="region_id" name="region_id" class="mt-1 block w-full rounded-md border-slate-400 text-sm text-slate-900">
                            <option value="">Semua 4 Wilayah</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" @selected($filterRegionId === $region->id)>{{ $region->kode }} — {{ $region->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenis" class="block text-sm font-semibold text-slate-800">Jenis Situs</label>
                        <select id="jenis" name="jenis" class="mt-1 block w-full rounded-md border-slate-400 text-sm text-slate-900">
                            <option value="">Semua Jenis</option>
                            <option value="portal_utama" @selected($filterJenis === 'portal_utama')>Portal Utama (IPP Penuh)</option>
                            <option value="perangkat_daerah" @selected($filterJenis === 'perangkat_daerah')>Perangkat Daerah (IPP Teknis)</option>
                        </select>
                    </div>
                    <div>
                        <label for="tingkatan" class="block text-sm font-semibold text-slate-800">Tingkatan Prioritas</label>
                        <select id="tingkatan" name="tingkatan" class="mt-1 block w-full rounded-md border-slate-400 text-sm text-slate-900">
                            <option value="">Semua Tingkatan</option>
                            <option value="1" @selected($filterTingkatan === 1)>Tingkatan 1 — Sangat Mendesak</option>
                            <option value="2" @selected($filterTingkatan === 2)>Tingkatan 2 — Menengah</option>
                            <option value="3" @selected($filterTingkatan === 3)>Tingkatan 3 — Pemeliharaan</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm font-semibold rounded-md hover:bg-slate-900">Terapkan</button>
                        <a href="{{ route('dashboard') }}" class="px-4 py-2 border border-slate-400 text-slate-800 text-sm font-semibold rounded-md hover:bg-slate-50">Reset</a>
                    </div>
                </form>
            </section>

            <!-- Kartu Ringkas -->
            <section aria-label="Ringkasan indikator utama" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white border border-slate-200 rounded-lg p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-slate-700">Situs Aktif / Gagal Dimuat</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">
                        {{ $activeWebsitesCount }}
                        <span class="text-sm font-semibold text-red-800">/ {{ $failedWebsites->count() }} gagal</span>
                    </p>
                </div>
                <div class="bg-white border border-slate-200 rounded-lg p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-slate-700">Rata-Rata IA</p>
                    <p class="mt-2 text-2xl font-bold text-blue-900">{{ NumberFormatter::format($avgIA) }}</p>
                    <p class="mt-0.5 text-xs text-slate-700">Indeks Aksesibilitas</p>
                </div>
                <div class="bg-white border border-slate-200 rounded-lg p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-slate-700">Rata-Rata IP</p>
                    <p class="mt-2 text-2xl font-bold text-blue-900">{{ NumberFormatter::format($avgIP) }}</p>
                    <p class="mt-0.5 text-xs text-slate-700">Indeks Performa</p>
                </div>
                <div class="bg-white border border-slate-200 rounded-lg p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-slate-700">Rata-Rata IU</p>
                    <p class="mt-2 text-2xl font-bold text-blue-900">{{ NumberFormatter::format($avgIU) }}</p>
                    <p class="mt-0.5 text-xs text-slate-700">Portal Utama Disurvei</p>
                </div>
                <div class="bg-white border border-slate-200 rounded-lg p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-slate-700">Distribusi Tingkatan</p>
                    <div class="mt-2 flex flex-wrap gap-1.5 text-xs font-bold">
                        <span class="px-2 py-0.5 rounded bg-red-100 text-red-900">T1: {{ $tierDistribution[1] }}</span>
                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-950">T2: {{ $tierDistribution[2] }}</span>
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-900">T3: {{ $tierDistribution[3] }}</span>
                    </div>
                </div>
            </section>

            @if (! $activeSnapshot)
                <div class="bg-white border border-slate-200 rounded-lg p-6 text-sm text-slate-800">
                    Belum ada snapshot penilaian.
                    @if (Auth::user()->isPeneliti())
                        Buka halaman <a href="{{ route('snapshot.index') }}" class="font-semibold text-blue-800 underline">Snapshot</a> dan klik <strong>Hitung Ulang &amp; Simpan Snapshot</strong> untuk menghasilkan grafik dan peringkat.
                    @else
                        Hubungi Peneliti untuk membuat snapshot evaluasi terlebih dahulu.
                    @endif
                </div>
            @else
                @if (! empty($activeSnapshot->catatan_peringatan))
                    <div role="status" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                        <p class="font-bold">Catatan Snapshot:</p>
                        <ul class="mt-1 list-disc list-inside space-y-1">
                            @foreach ($activeSnapshot->catatan_peringatan as $note)
                                <li>{{ $note }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Grafik 1: Batang Peringkat IPP -->
                <x-accessible-chart
                    id="chart-ipp-ranking"
                    title="Grafik Batang Peringkat Indeks Prioritas Perbaikan (IPP)"
                    subtitle="Semakin tinggi nilai IPP, semakin mendesak kebutuhan perbaikan portal."
                    heightClass="h-96"
                >
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption class="px-4 py-2 text-left text-xs font-semibold text-slate-700 bg-slate-50">
                            Tabel data alternatif Grafik Peringkat IPP ({{ $activeSnapshot->nama }})
                        </caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-2 text-left font-semibold text-slate-800">Instansi / Situs</th>
                                <th scope="col" class="px-4 py-2 text-left font-semibold text-slate-800">Wilayah</th>
                                <th scope="col" class="px-4 py-2 text-left font-semibold text-slate-800">Kelompok</th>
                                <th scope="col" class="px-4 py-2 text-right font-semibold text-slate-800">IPP</th>
                                <th scope="col" class="px-4 py-2 text-left font-semibold text-slate-800">Tingkatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($ippChartRows as $row)
                                <tr>
                                    <td class="px-4 py-2 font-medium text-slate-900">
                                        <a href="{{ route('situs.show', ['website' => $row['website_id'], 'snapshot_id' => $activeSnapshot->id]) }}" class="text-blue-800 underline hover:text-blue-950">
                                            {{ $row['label'] }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-2 text-slate-800">{{ $row['wilayah'] }}</td>
                                    <td class="px-4 py-2 text-slate-800">{{ $row['jenis_ipp'] }}</td>
                                    <td class="px-4 py-2 text-right font-bold text-slate-900">{{ $row['ipp_formatted'] }}</td>
                                    <td class="px-4 py-2"><x-badge-tier :tingkatan="$row['tingkatan']" /></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-4 text-center text-slate-700">Tidak ada data situs sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-accessible-chart>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Grafik 2: Perbandingan per 4 Wilayah -->
                    <x-accessible-chart
                        id="chart-wilayah"
                        title="Perbandingan Rata-Rata Indeks per 4 Wilayah Penyangga IKN"
                        subtitle="Rata-rata IA, IP, IU (portal disurvei), dan IPP pada PPU, KUKAR, BPN, dan SMD."
                    >
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption class="px-4 py-2 text-left text-xs font-semibold text-slate-700 bg-slate-50">
                                Tabel data alternatif Perbandingan Indeks per 4 Wilayah
                            </caption>
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Wilayah</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">Situs</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">IA</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">IP</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">IU</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">IPP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($regionComparisonRows as $rRow)
                                    <tr>
                                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $rRow['kode'] }} — {{ $rRow['nama'] }}</td>
                                        <td class="px-3 py-2 text-right text-slate-800">{{ $rRow['jumlah_situs'] }}</td>
                                        <td class="px-3 py-2 text-right text-slate-900">{{ $rRow['ia_formatted'] }}</td>
                                        <td class="px-3 py-2 text-right text-slate-900">{{ $rRow['ip_formatted'] }}</td>
                                        <td class="px-3 py-2 text-right text-slate-900">{{ $rRow['iu_formatted'] }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-slate-900">{{ $rRow['ipp_formatted'] }}</td>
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
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption class="px-4 py-2 text-left text-xs font-semibold text-slate-700 bg-slate-50">
                                Tabel data alternatif Perbandingan Performa Seluler vs Komputer
                            </caption>
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Instansi / Situs</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">Seluler</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">Komputer</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">IP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @forelse ($devicePerformanceRows as $dRow)
                                    <tr>
                                        <td class="px-3 py-2 font-medium text-slate-900">{{ $dRow['label'] }}</td>
                                        <td class="px-3 py-2 text-right text-slate-900">{{ $dRow['seluler_formatted'] }}</td>
                                        <td class="px-3 py-2 text-right text-slate-900">{{ $dRow['komputer_formatted'] }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-slate-900">{{ $dRow['ip_formatted'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-3 py-4 text-center text-slate-700">Belum ada data performa sesuai filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-accessible-chart>
                </div>

                @if ($failedWebsites->isNotEmpty())
                    <section aria-label="Situs gagal dimuat yang dikecualikan" class="bg-white border border-red-200 rounded-lg p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-red-900">Situs Gagal Dimuat (Dikecualikan dari Min–Max IA &amp; Peringkat)</h2>
                        <ul class="mt-2 list-disc list-inside text-sm text-slate-800 space-y-1">
                            @foreach ($failedWebsites as $failed)
                                <li>
                                    <a href="{{ route('situs.show', $failed) }}" class="font-semibold text-blue-800 underline">{{ $failed->url }}</a>
                                    ({{ $failed->institution->region->kode }} — {{ $failed->institution->nama }}):
                                    <span class="text-red-800">{{ $failed->alasan_status ?? 'Tidak dapat diakses saat pengujian.' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <script>
                    window.__DEAPU_DASHBOARD_CHARTS__ = {
                        ipp: @json($ippChartRows),
                        regions: @json($regionComparisonRows),
                        devices: @json($devicePerformanceRows)
                    };
                </script>
            @endif
        </div>
    </div>
</x-app-layout>
