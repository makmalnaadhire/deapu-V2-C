@php
    use App\Support\NumberFormatter;
@endphp

<x-app-layout>
    <x-slot name="title">Rincian {{ $website->institution->nama }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-brand">{{ $website->institution->region->kode }}: {{ $website->institution->region->nama }}</p>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">{{ $website->institution->nama }}</h1>
                <p class="mt-0.5 text-sm text-mid-gray break-all">
                    <a href="{{ $website->url }}" target="_blank" rel="noopener noreferrer" class="text-brand underline underline-offset-4 hover:text-brand-strong">{{ $website->url }}</a>
                </p>
            </div>
            <a href="{{ route('prioritas.index', array_filter(['snapshot_id' => $activeSnapshot?->id])) }}"
               class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-3 rounded-control border border-control bg-paper text-sm font-semibold text-ink hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                Kembali ke Peringkat
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Profil & Status Situs -->
            <section aria-label="Profil situs dan ringkasan indeks" class="bg-paper border border-hairline rounded-card p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline pb-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-control px-3 py-1 text-xs font-semibold {{ $website->disurvei ? 'bg-brand-soft text-brand' : 'bg-canvas text-ink' }}">
                            {{ $website->jenis === 'portal_utama' ? 'Portal Utama (IPP Penuh)' : 'Perangkat Daerah (IPP Teknis)' }}
                        </span>
                        <span class="inline-flex items-center rounded-control px-3 py-1 text-xs font-semibold {{ $website->status === 'aktif' ? 'bg-pass-bg text-pass' : 'bg-fail-bg text-fail' }}">
                            Status: {{ $website->status === 'aktif' ? 'Aktif' : 'Gagal Dimuat' }}
                        </span>
                        <span class="inline-flex items-center rounded-control px-3 py-1 text-xs font-semibold bg-canvas text-ink">
                            Halaman Terdaftar: {{ $website->pages->count() }}/5
                        </span>
                        @if ($website->disurvei)
                            <span class="inline-flex items-center rounded-control px-3 py-1 text-xs font-semibold bg-brand-soft text-brand">
                                Responden Survei Valid: {{ $validSurveyCount }} (Ditolak: {{ $invalidSurveyCount }})
                            </span>
                        @endif
                    </div>

                    @if ($snapshots->isNotEmpty())
                        <form method="GET" action="{{ route('situs.show', $website) }}" class="flex flex-wrap items-center gap-2">
                            <label for="snapshot_id" class="text-xs font-semibold text-ink">Snapshot:</label>
                            <select id="snapshot_id" name="snapshot_id" class="rounded-control border-control text-xs text-ink">
                                @foreach ($snapshots as $snap)
                                    <option value="{{ $snap->id }}" @selected($activeSnapshot && $activeSnapshot->id === $snap->id)>{{ $snap->nama }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control bg-brand text-paper hover:bg-brand-strong text-xs px-2.5 font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Tampilkan</button>
                        </form>
                    @endif
                </div>

                @if ($website->status === 'gagal_dimuat')
                    <div class="rounded-control border border-fail bg-fail-bg p-4 text-sm text-fail">
                        <strong>Situs Berstatus Gagal Dimuat:</strong> {{ $website->alasan_status ?? 'Tidak dapat diakses saat pengujian.' }}
                        @if ($website->tanggal_cek)
                            (Tanggal cek: {{ $website->tanggal_cek->format('d/m/Y') }}).
                        @endif
                        Situs ini dikecualikan dari perhitungan min–max IA dan peringkat prioritas.
                    </div>
                @elseif ($score)
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                        <div class="rounded-card border border-hairline bg-surface-alt p-3">
                            <p class="text-xs font-semibold text-mid-gray">Masalah/Hal (x)</p>
                            <p class="mt-1 text-xl font-semibold text-ink">{{ NumberFormatter::format($score->nilai_akses_mentah) }}</p>
                        </div>
                        <div class="rounded-card border border-hairline bg-surface-alt p-3">
                            <p class="text-xs font-semibold text-mid-gray">Indeks Aksesibilitas (IA)</p>
                            <p class="mt-1 text-xl font-semibold text-brand">{{ NumberFormatter::format($score->ia) }}</p>
                        </div>
                        <div class="rounded-card border border-hairline bg-surface-alt p-3">
                            <p class="text-xs font-semibold text-mid-gray">Indeks Performa (IP)</p>
                            <p class="mt-1 text-xl font-semibold text-brand">{{ NumberFormatter::format($score->ip) }}</p>
                        </div>
                        <div class="rounded-card border border-hairline bg-surface-alt p-3">
                            <p class="text-xs font-semibold text-mid-gray">Indeks Usability (IU)</p>
                            <p class="mt-1 text-xl font-semibold text-brand">{{ NumberFormatter::format($score->iu) }}</p>
                        </div>
                        <div class="rounded-card border border-brand-line bg-brand-soft p-3">
                            <p class="text-xs font-semibold text-brand">{{ $score->jenis_ipp === 'penuh' ? 'IPP Penuh' : 'IPP Teknis' }}</p>
                            <p class="mt-1 text-xl font-semibold text-brand">{{ NumberFormatter::format($score->ipp) }}</p>
                        </div>
                        <div class="rounded-card border border-hairline bg-surface-alt p-3">
                            <p class="text-xs font-semibold text-mid-gray">Peringkat &amp; Tingkatan</p>
                            @if ($score->peringkat !== null)
                                <p class="mt-1 text-lg font-semibold text-ink">#{{ $score->peringkat }}</p>
                                <div class="mt-1"><x-badge-tier :tingkatan="$score->tingkatan" class="!whitespace-normal" /></div>
                            @else
                                <p class="mt-1 text-sm font-semibold text-ink">Tidak diperingkat</p>
                            @endif
                        </div>
                    </div>
                @elseif (! $activeSnapshot)
                    <p class="text-sm text-mid-gray">Belum ada snapshot penilaian.</p>
                @else
                    <p class="text-sm text-mid-gray">Tidak diperingkat: situs ini tidak punya nilai pada snapshot terpilih. Pastikan data Lighthouse dan survei (untuk Portal Utama) sudah lengkap, lalu buat snapshot baru.</p>
                @endif
            </section>

            <!-- Metrik Lighthouse per Halaman & Perangkat -->
            <section aria-label="Metrik performa Lighthouse per halaman" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline">
                    <h2 class="text-base font-semibold text-ink">Metrik Performa Lighthouse (Median per Halaman &amp; Perangkat)</h2>
                    <p class="mt-0.5 text-xs text-mid-gray">Ambang LCP (Largest Contentful Paint) ideal Google Core Web Vitals adalah <strong>&le; 2,5 detik</strong>.</p>
                </div>
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-situs-show-1">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-situs-show-1" class="sr-only">Tabel median metrik Lighthouse per halaman dan perangkat</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Halaman</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Perangkat</th>
                                <th scope="col" class="px-4 py-3 text-center font-semibold text-ink">Percobaan</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Skor</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">FCP (dtk)</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">LCP (dtk) &amp; Indikator &le; 2,5</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">TBT (ms)</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">CLS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @forelse ($website->pages as $page)
                                @foreach (['seluler', 'komputer'] as $device)
                                    @php $m = $lighthouseByPage[$page->id][$device] ?? null; @endphp
                                    <tr class="hover:bg-surface-alt">
                                        <td class="px-4 py-2.5 text-ink">
                                            <span class="font-semibold">#{{ $page->urutan }} ({{ ucfirst($page->tipe) }})</span>
                                            <div class="text-xs text-mid-gray break-all">{{ $page->url }}</div>
                                        </td>
                                        <td class="px-4 py-2.5 font-medium text-ink">{{ ucfirst($device) }}</td>
                                        @if ($m)
                                            <td class="px-4 py-2.5 text-center text-ink">{{ $m['count'] }}/3</td>
                                            <td class="px-4 py-2.5 text-right font-semibold text-ink">{{ NumberFormatter::format($m['skor']) }}</td>
                                            <td class="px-4 py-2.5 text-right text-ink">{{ NumberFormatter::format($m['fcp_s']) }}</td>
                                            <td class="px-4 py-2.5">
                                                <span class="font-semibold text-ink">{{ NumberFormatter::format($m['lcp_s']) }} dtk</span>
                                                <span class="ms-1 inline-flex items-center rounded-control px-2 py-0.5 text-xs font-semibold {{ $m['lcp_baik'] ? 'bg-pass-bg text-pass' : 'bg-fail-bg text-fail' }}">
                                                    {{ $m['lcp_baik'] ? 'Baik (≤ 2,5 dtk)' : 'Lambat (> 2,5 dtk)' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-2.5 text-right text-ink">{{ NumberFormatter::format($m['tbt_ms']) }}</td>
                                            <td class="px-4 py-2.5 text-right text-ink">{{ number_format($m['cls'], 2, ',', '.') }}</td>
                                        @else
                                            <td colspan="6" class="px-4 py-2.5 text-mid-gray italic">Belum ada data pengujian Lighthouse.</td>
                                        @endif
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-6 text-center text-mid-gray">Belum ada halaman terdaftar pada situs ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Rincian Masalah Unik Aksesibilitas per Halaman -->
            <section aria-label="Rincian masalah unik aksesibilitas per halaman" class="space-y-4">
                <h2 class="text-lg font-semibold text-ink">Rincian Masalah Unik Aksesibilitas (Union Set WCAG 2.1 Level A/AA)</h2>

                @forelse ($website->pages as $page)
                    <div class="bg-paper border border-hairline rounded-card overflow-hidden">
                        <div class="px-5 py-3 bg-surface-alt border-b border-hairline flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-semibold text-ink">Halaman {{ $page->urutan }} ({{ ucfirst($page->tipe) }}): {{ $page->url }}</h3>
                            </div>
                            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                                <span class="px-2.5 py-0.5 rounded-control bg-brand-soft text-brand">
                                    {{ $page->uniqueIssues->count() }} Masalah Unik Terhitung
                                </span>
                                <span class="px-2.5 py-0.5 rounded-control bg-warning-bg text-warning">
                                    {{ $page->rawFindings->count() }} Perlu Tinjau (Tidak Masuk IA)
                                </span>
                            </div>
                        </div>

                        <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-situs-show-2-{{ $page->id }}">
                            <table class="min-w-full divide-y divide-hairline text-sm">
                                <caption id="tabel-situs-show-2-{{ $page->id }}" class="sr-only">Daftar masalah unik aksesibilitas pada halaman {{ $page->url }}</caption>
                                <thead class="bg-paper">
                                    <tr>
                                        <th scope="col" class="px-4 py-2.5 text-left font-semibold text-ink">Kriteria WCAG</th>
                                        <th scope="col" class="px-4 py-2.5 text-left font-semibold text-ink">Selector Elemen Ternormalisasi</th>
                                        <th scope="col" class="px-4 py-2.5 text-left font-semibold text-ink">Alat Pendeteksi</th>
                                        <th scope="col" class="px-4 py-2.5 text-left font-semibold text-ink">Status Verifikasi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-hairline bg-paper">
                                    @forelse ($page->uniqueIssues as $issue)
                                        @php
                                            $latestVerification = $issue->manualVerifications->sortByDesc('id')->first();
                                            $verLabel = match ($latestVerification?->hasil) {
                                                'benar_masalah' => ['Benar Masalah', 'bg-fail-bg text-fail'],
                                                'positif_palsu' => ['Positif Palsu', 'bg-pass-bg text-pass'],
                                                'menunggu' => ['Menunggu Verifikasi', 'bg-warning-bg text-warning'],
                                                default => ['Belum Disampel', 'bg-canvas text-ink'],
                                            };
                                        @endphp
                                        <tr class="hover:bg-surface-alt">
                                            <td class="px-4 py-2.5 font-semibold text-ink">{{ $issue->kriteria_wcag }}</td>
                                            <td class="px-4 py-2.5 font-mono text-xs text-ink break-all">{{ $issue->selector_norm }}</td>
                                            <td class="px-4 py-2.5">
                                                <div class="flex flex-wrap gap-1.5">
                                                    @if ($issue->terdeteksi_axe)
                                                        <span class="px-2 py-0.5 rounded bg-brand-soft text-brand text-xs font-semibold">axe</span>
                                                    @endif
                                                    @if ($issue->terdeteksi_wave)
                                                        <span class="px-2 py-0.5 rounded bg-canvas text-ink text-xs font-semibold">WAVE</span>
                                                    @endif
                                                    @if ($issue->terdeteksi_equal_access)
                                                        <span class="px-2 py-0.5 rounded bg-teal-100 text-teal-900 text-xs font-semibold">Equal Access</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-4 py-2.5">
                                                <span class="inline-flex items-center rounded-control px-2.5 py-0.5 text-xs font-semibold {{ $verLabel[1] }}">
                                                    {{ $verLabel[0] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-4 text-center text-mid-gray">Tidak ada masalah unik WCAG A/AA tercatat pada halaman ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="bg-paper border border-hairline rounded-card p-5 text-sm text-mid-gray">Belum ada halaman terdaftar.</div>
                @endforelse
            </section>
        </div>
    </div>
</x-app-layout>
