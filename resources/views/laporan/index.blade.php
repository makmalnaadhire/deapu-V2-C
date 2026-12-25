@php
    use App\Support\NumberFormatter;
@endphp

<x-app-layout>
    <x-slot name="title">Laporan</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">Pusat Laporan &amp; Ekspor Evaluasi DEAPU</h1>
                <p class="mt-1 text-sm text-slate-700">
                    Unduh laporan PDF resmi, buku kerja Excel (.xlsx) multi-lembar, serta ringkasan CSV berbasis snapshot evaluasi.
                </p>
            </div>

            @if ($snapshots->isNotEmpty())
                <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="snapshot_id" class="text-xs font-semibold text-slate-800">Snapshot:</label>
                    <select id="snapshot_id" name="snapshot_id" class="rounded-md border-control text-sm text-slate-900">
                        @foreach ($snapshots as $snap)
                            <option value="{{ $snap->id }}" @selected($activeSnapshot && $activeSnapshot->id === $snap->id)>{{ $snap->nama }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="inline-flex items-center rounded-control bg-ink text-paper hover:bg-ink-soft text-sm px-3 py-2 font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">Tampilkan</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (! $activeSnapshot || ! $payload)
                <div class="bg-white border border-slate-200 rounded-lg p-6 text-sm text-slate-800">
                    Belum ada snapshot evaluasi tersimpan untuk diekspor.
                    @if (Auth::user()->isPeneliti())
                        Buka halaman <a href="{{ route('snapshot.index') }}" class="font-semibold text-blue-800 underline">Snapshot</a> terlebih dahulu.
                    @endif
                </div>
            @else
                <!-- Kartu Tombol Unduh -->
                <section aria-label="Pilihan format ekspor laporan" class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 flex flex-col justify-between space-y-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Laporan Lengkap PDF (.pdf)</h2>
                            <p class="mt-1 text-sm text-slate-700">
                                Mencakup ringkasan dasbor, tabel peringkat Portal Utama &amp; Perangkat Daerah, situs gagal dimuat, rincian per situs, dan simulasi 4 preset bobot.
                            </p>
                        </div>
                        <a href="{{ route('laporan.pdf', ['snapshot_id' => $activeSnapshot->id]) }}"
                           class="inline-flex items-center justify-center px-4 py-2.5 rounded-md bg-blue-800 text-white text-sm font-semibold hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                            Unduh Laporan PDF
                        </a>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 flex flex-col justify-between space-y-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Buku Kerja Excel (.xlsx)</h2>
                            <p class="mt-1 text-sm text-slate-700">
                                Berkas Excel multi-lembar kerja: Portal Utama (IPP Penuh), Perangkat Daerah (IPP Teknis), Rincian Situs Terolah, dan Situs Gagal Dimuat.
                            </p>
                        </div>
                        <a href="{{ route('laporan.xlsx', ['snapshot_id' => $activeSnapshot->id]) }}"
                           class="inline-flex items-center justify-center px-4 py-2.5 rounded-md bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                            Unduh Buku Kerja Excel (.xlsx)
                        </a>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 flex flex-col justify-between space-y-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Tabel Skor Ringkasan (.csv)</h2>
                            <p class="mt-1 text-sm text-slate-700">
                                Seluruh tabel skor indeks, peringkat, tingkatan, dan status situs dalam format CSV ber-UTF-8 BOM.
                            </p>
                        </div>
                        <a href="{{ route('laporan.csv', ['snapshot_id' => $activeSnapshot->id]) }}"
                           class="inline-flex items-center justify-center px-4 py-2.5 rounded-md border border-slate-500 bg-white text-slate-900 text-sm font-semibold hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                            Unduh Ringkasan CSV
                        </a>
                    </div>
                </section>

                <!-- Pratinjau Ringkasan Laporan -->
                <section aria-label="Pratinjau isi laporan aktif" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Pratinjau Data Terolah: {{ $activeSnapshot->nama }}</h2>
                            <p class="text-xs text-slate-700">
                                Situs Aktif: {{ $payload['active_count'] }} |
                                Situs Diperingkat: {{ $payload['ranked_count'] }} |
                                Gagal Dimuat (Dikecualikan): {{ $payload['failed_websites']->count() }} |
                                Rata-rata IA: {{ NumberFormatter::format($payload['avg_ia']) }} |
                                Rata-rata IP: {{ NumberFormatter::format($payload['avg_ip']) }} |
                                Rata-rata IU: {{ NumberFormatter::format($payload['avg_iu']) }}
                            </p>
                        </div>
                    </div>

                    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-laporan-index-1">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption id="tabel-laporan-index-1" class="sr-only">Pratinjau seluruh situs diperingkat pada snapshot terpilih, Portal Utama lebih dulu</caption>
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Kelompok</th>
                                    <th scope="col" class="px-3 py-3 text-center font-semibold text-slate-800">Peringkat</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Instansi &amp; Wilayah</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold text-slate-800">IA</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold text-slate-800">IP</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold text-slate-800">IU</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold text-slate-800">IPP</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Tingkatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($payload['site_details'] as $detail)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5 text-xs font-semibold text-slate-800">{{ $detail['kelompok'] }}</td>
                                        <td class="px-3 py-2.5 text-center font-bold text-slate-900">#{{ $detail['peringkat'] }}</td>
                                        <th scope="row" class="px-4 py-2.5 text-left font-normal">
                                            <div class="font-medium text-slate-900">{{ $detail['instansi'] }}</div>
                                            <div class="text-xs text-slate-700">{{ $detail['wilayah_kode'] }}, {{ $detail['url'] }}</div>
                                        </th>
                                        <td class="px-3 py-2.5 text-right text-slate-900">{{ NumberFormatter::format($detail['ia']) }}</td>
                                        <td class="px-3 py-2.5 text-right text-slate-900">{{ NumberFormatter::format($detail['ip']) }}</td>
                                        <td class="px-3 py-2.5 text-right text-slate-900">{{ NumberFormatter::format($detail['iu']) }}</td>
                                        <td class="px-3 py-2.5 text-right font-bold text-slate-900">{{ NumberFormatter::format($detail['ipp']) }}</td>
                                        <td class="px-4 py-2.5"><x-badge-tier :tingkatan="$detail['tingkatan']" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <x-situs-tidak-diperingkat :pesan="array_column($payload['unranked_sites'], 'pesan')" />
            @endif
        </div>
    </div>
</x-app-layout>
