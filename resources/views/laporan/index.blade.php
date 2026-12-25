@php
    use App\Support\NumberFormatter;
@endphp

<x-app-layout>
    <x-slot name="title">Laporan</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Pusat Laporan &amp; Ekspor Evaluasi DEAPU</h1>
                <p class="mt-1 text-sm text-mid-gray">
                    Unduh laporan PDF resmi, buku kerja Excel (.xlsx) multi-lembar, serta ringkasan CSV berbasis snapshot evaluasi.
                </p>
            </div>

            @if ($snapshots->isNotEmpty())
                <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap sm:flex-nowrap sm:shrink-0 items-center gap-2">
                    <label for="snapshot_id" class="text-xs font-semibold text-ink">Snapshot:</label>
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
            @if (! $activeSnapshot || ! $payload)
                <div class="bg-paper border border-hairline rounded-card p-6 text-sm text-ink">
                    Belum ada snapshot evaluasi tersimpan untuk diekspor.
                    @if (Auth::user()->isPeneliti())
                        Buka halaman <a href="{{ route('snapshot.index') }}" class="font-semibold text-brand underline underline-offset-4">Snapshot</a> terlebih dahulu.
                    @endif
                </div>
            @else
                <!-- Kartu Tombol Unduh -->
                <section aria-label="Pilihan format ekspor laporan" class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div class="bg-paper border border-hairline rounded-card p-6 flex flex-col justify-between space-y-4">
                        <div>
                            <h2 class="text-base font-semibold text-ink">Laporan Lengkap PDF (.pdf)</h2>
                            <p class="mt-1 text-sm text-mid-gray">
                                Mencakup ringkasan dasbor, tabel peringkat Portal Utama &amp; Perangkat Daerah, situs gagal dimuat, rincian per situs, dan simulasi 4 preset bobot.
                            </p>
                        </div>
                        <a href="{{ route('laporan.pdf', ['snapshot_id' => $activeSnapshot->id]) }}"
                           class="inline-flex min-h-[44px] items-center justify-center px-4 rounded-control bg-brand text-paper text-sm font-semibold hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            Unduh Laporan PDF
                        </a>
                    </div>

                    <div class="bg-paper border border-hairline rounded-card p-6 flex flex-col justify-between space-y-4">
                        <div>
                            <h2 class="text-base font-semibold text-ink">Buku Kerja Excel (.xlsx)</h2>
                            <p class="mt-1 text-sm text-mid-gray">
                                Berkas Excel multi-lembar kerja: Portal Utama (IPP Penuh), Perangkat Daerah (IPP Teknis), Rincian Situs Terolah, Situs Gagal Dimuat, dan Situs Tidak Diperingkat.
                            </p>
                        </div>
                        <a href="{{ route('laporan.xlsx', ['snapshot_id' => $activeSnapshot->id]) }}"
                           class="inline-flex min-h-[44px] items-center justify-center rounded-control border border-control bg-paper px-4 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            Unduh Buku Kerja Excel (.xlsx)
                        </a>
                    </div>

                    <div class="bg-paper border border-hairline rounded-card p-6 flex flex-col justify-between space-y-4">
                        <div>
                            <h2 class="text-base font-semibold text-ink">Tabel Skor Ringkasan (.csv)</h2>
                            <p class="mt-1 text-sm text-mid-gray">
                                Seluruh tabel skor indeks, peringkat, tingkatan, dan status situs dalam format CSV ber-UTF-8 BOM.
                            </p>
                        </div>
                        <a href="{{ route('laporan.csv', ['snapshot_id' => $activeSnapshot->id]) }}"
                           class="inline-flex min-h-[44px] items-center justify-center px-4 rounded-control border border-control bg-paper text-ink text-sm font-semibold hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            Unduh Ringkasan CSV
                        </a>
                    </div>
                </section>

                <!-- Pratinjau Ringkasan Laporan -->
                <section aria-label="Pratinjau isi laporan aktif" class="bg-paper border border-hairline rounded-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-hairline flex flex-wrap justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-ink">Pratinjau Data Terolah: {{ $activeSnapshot->nama }}</h2>
                            <p class="text-xs text-mid-gray">
                                Situs Aktif: {{ $payload['active_count'] }} |
                                Situs Diperingkat: {{ $payload['ranked_count'] }} |
                                Gagal Dimuat (Dikecualikan): {{ $payload['failed_websites']->count() }} |
                                Rata-rata IA: {{ NumberFormatter::format($payload['avg_ia']) }} |
                                Rata-rata IP: {{ NumberFormatter::format($payload['avg_ip']) }} |
                                Rata-rata IU: {{ NumberFormatter::format($payload['avg_iu']) }}
                            </p>
                        </div>
                    </div>

                    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-laporan-index-1">
                        <table class="min-w-full divide-y divide-hairline text-sm">
                            <caption id="tabel-laporan-index-1" class="sr-only">Pratinjau seluruh situs diperingkat pada snapshot terpilih, Portal Utama lebih dulu</caption>
                            <thead class="bg-surface-alt">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Kelompok</th>
                                    <th scope="col" class="px-3 py-3 text-center font-semibold text-ink">Peringkat</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Instansi &amp; Wilayah</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold text-ink">IA</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold text-ink">IP</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold text-ink">IU</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold text-ink">IPP</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Tingkatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline bg-paper">
                                @foreach ($payload['site_details'] as $detail)
                                    <tr class="hover:bg-surface-alt">
                                        <td class="px-4 py-2.5 text-xs font-semibold text-ink">{{ $detail['kelompok'] }}</td>
                                        <td class="px-3 py-2.5 text-center font-semibold text-ink">#{{ $detail['peringkat'] }}</td>
                                        <th scope="row" class="px-4 py-2.5 text-left font-normal">
                                            <div class="font-medium text-ink">{{ $detail['instansi'] }}</div>
                                            <div class="text-xs text-mid-gray">{{ $detail['wilayah_kode'] }}, {{ $detail['url'] }}</div>
                                        </th>
                                        <td class="px-3 py-2.5 text-right text-ink">{{ NumberFormatter::format($detail['ia']) }}</td>
                                        <td class="px-3 py-2.5 text-right text-ink">{{ NumberFormatter::format($detail['ip']) }}</td>
                                        <td class="px-3 py-2.5 text-right text-ink">{{ NumberFormatter::format($detail['iu']) }}</td>
                                        <td class="px-3 py-2.5 text-right font-semibold text-ink">{{ NumberFormatter::format($detail['ipp']) }}</td>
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
