@php
    use App\Support\NumberFormatter;
@endphp

<x-app-layout>
    <x-slot name="title">Rincian {{ $website->institution->nama }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase text-blue-900">{{ $website->institution->region->kode }}: {{ $website->institution->region->nama }}</p>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">{{ $website->institution->nama }}</h1>
                <p class="mt-0.5 text-sm text-slate-700 break-all">
                    <a href="{{ $website->url }}" target="_blank" rel="noopener noreferrer" class="text-blue-800 underline hover:text-blue-950">{{ $website->url }}</a>
                </p>
            </div>
            <a href="{{ route('prioritas.index', array_filter(['snapshot_id' => $activeSnapshot?->id])) }}"
               class="inline-flex items-center px-3 py-2 rounded-md border border-slate-400 bg-white text-sm font-semibold text-slate-800 hover:bg-slate-50">
                Kembali ke Peringkat
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Profil & Status Situs -->
            <section aria-label="Profil situs dan ringkasan indeks" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $website->disurvei ? 'bg-blue-100 text-blue-900' : 'bg-slate-200 text-slate-900' }}">
                            {{ $website->jenis === 'portal_utama' ? 'Portal Utama (IPP Penuh)' : 'Perangkat Daerah (IPP Teknis)' }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $website->status === 'aktif' ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-900' }}">
                            Status: {{ $website->status === 'aktif' ? 'Aktif' : 'Gagal Dimuat' }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold bg-slate-100 text-slate-800">
                            Halaman Terdaftar: {{ $website->pages->count() }}/5
                        </span>
                        @if ($website->disurvei)
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold bg-blue-50 text-blue-900">
                                Responden Survei Valid: {{ $validSurveyCount }} (Ditolak: {{ $invalidSurveyCount }})
                            </span>
                        @endif
                    </div>

                    @if ($snapshots->isNotEmpty())
                        <form method="GET" action="{{ route('situs.show', $website) }}" class="flex flex-wrap items-center gap-2">
                            <label for="snapshot_id" class="text-xs font-semibold text-slate-800">Snapshot:</label>
                            <select id="snapshot_id" name="snapshot_id" class="rounded-md border-control text-xs text-slate-900">
                                @foreach ($snapshots as $snap)
                                    <option value="{{ $snap->id }}" @selected($activeSnapshot && $activeSnapshot->id === $snap->id)>{{ $snap->nama }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="inline-flex items-center rounded-control bg-ink text-paper hover:bg-ink-soft text-xs px-2.5 py-1.5 font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">Tampilkan</button>
                        </form>
                    @endif
                </div>

                @if ($website->status === 'gagal_dimuat')
                    <div class="rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-900">
                        <strong>Situs Berstatus Gagal Dimuat:</strong> {{ $website->alasan_status ?? 'Tidak dapat diakses saat pengujian.' }}
                        @if ($website->tanggal_cek)
                            (Tanggal cek: {{ $website->tanggal_cek->format('d/m/Y') }}).
                        @endif
                        Situs ini dikecualikan dari perhitungan min–max IA dan peringkat prioritas.
                    </div>
                @elseif ($score)
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p class="text-xs font-semibold text-slate-700">Masalah/Hal (x)</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">{{ NumberFormatter::format($score->nilai_akses_mentah) }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p class="text-xs font-semibold text-slate-700">Indeks Aksesibilitas (IA)</p>
                            <p class="mt-1 text-xl font-bold text-blue-900">{{ NumberFormatter::format($score->ia) }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p class="text-xs font-semibold text-slate-700">Indeks Performa (IP)</p>
                            <p class="mt-1 text-xl font-bold text-blue-900">{{ NumberFormatter::format($score->ip) }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p class="text-xs font-semibold text-slate-700">Indeks Usability (IU)</p>
                            <p class="mt-1 text-xl font-bold text-blue-900">{{ NumberFormatter::format($score->iu) }}</p>
                        </div>
                        <div class="rounded-lg border border-blue-300 bg-blue-50 p-3">
                            <p class="text-xs font-semibold text-blue-900">{{ $score->jenis_ipp === 'penuh' ? 'IPP Penuh' : 'IPP Teknis' }}</p>
                            <p class="mt-1 text-xl font-bold text-blue-950">{{ NumberFormatter::format($score->ipp) }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p class="text-xs font-semibold text-slate-700">Peringkat &amp; Tingkatan</p>
                            @if ($score->peringkat !== null)
                                <p class="mt-1 text-lg font-bold text-slate-900">#{{ $score->peringkat }}</p>
                                <div class="mt-1"><x-badge-tier :tingkatan="$score->tingkatan" /></div>
                            @else
                                <p class="mt-1 text-sm font-semibold text-ink">Tidak diperingkat</p>
                            @endif
                        </div>
                    </div>
                @elseif (! $activeSnapshot)
                    <p class="text-sm text-slate-700">Belum ada snapshot penilaian.</p>
                @else
                    <p class="text-sm text-slate-700">Tidak diperingkat: situs ini tidak punya nilai pada snapshot terpilih. Pastikan data Lighthouse dan survei (untuk Portal Utama) sudah lengkap, lalu buat snapshot baru.</p>
                @endif
            </section>

            <!-- Metrik Lighthouse per Halaman & Perangkat -->
            <section aria-label="Metrik performa Lighthouse per halaman" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h2 class="text-base font-bold text-slate-900">Metrik Performa Lighthouse (Median per Halaman &amp; Perangkat)</h2>
                    <p class="mt-0.5 text-xs text-slate-700">Ambang LCP (Largest Contentful Paint) ideal Google Core Web Vitals adalah <strong>&le; 2,5 detik</strong>.</p>
                </div>
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-situs-show-1">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="tabel-situs-show-1" class="sr-only">Tabel median metrik Lighthouse per halaman dan perangkat</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Halaman</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Perangkat</th>
                                <th scope="col" class="px-4 py-3 text-center font-semibold text-slate-800">Percobaan</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Skor</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">FCP (dtk)</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">LCP (dtk) &amp; Indikator &le; 2,5</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">TBT (ms)</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">CLS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($website->pages as $page)
                                @foreach (['seluler', 'komputer'] as $device)
                                    @php $m = $lighthouseByPage[$page->id][$device] ?? null; @endphp
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5 text-slate-900">
                                            <span class="font-semibold">#{{ $page->urutan }} ({{ ucfirst($page->tipe) }})</span>
                                            <div class="text-xs text-slate-700 break-all">{{ $page->url }}</div>
                                        </td>
                                        <td class="px-4 py-2.5 font-medium text-slate-900">{{ ucfirst($device) }}</td>
                                        @if ($m)
                                            <td class="px-4 py-2.5 text-center text-slate-800">{{ $m['count'] }}/3</td>
                                            <td class="px-4 py-2.5 text-right font-bold text-slate-900">{{ NumberFormatter::format($m['skor']) }}</td>
                                            <td class="px-4 py-2.5 text-right text-slate-800">{{ NumberFormatter::format($m['fcp_s']) }}</td>
                                            <td class="px-4 py-2.5">
                                                <span class="font-semibold text-slate-900">{{ NumberFormatter::format($m['lcp_s']) }} dtk</span>
                                                <span class="ms-1 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $m['lcp_baik'] ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-900' }}">
                                                    {{ $m['lcp_baik'] ? 'Baik (≤ 2,5 dtk)' : 'Lambat (> 2,5 dtk)' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-2.5 text-right text-slate-800">{{ NumberFormatter::format($m['tbt_ms']) }}</td>
                                            <td class="px-4 py-2.5 text-right text-slate-800">{{ number_format($m['cls'], 2, ',', '.') }}</td>
                                        @else
                                            <td colspan="6" class="px-4 py-2.5 text-slate-700 italic">Belum ada data pengujian Lighthouse.</td>
                                        @endif
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-6 text-center text-slate-700">Belum ada halaman terdaftar pada situs ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Rincian Masalah Unik Aksesibilitas per Halaman -->
            <section aria-label="Rincian masalah unik aksesibilitas per halaman" class="space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Rincian Masalah Unik Aksesibilitas (Union Set WCAG 2.1 Level A/AA)</h2>

                @forelse ($website->pages as $page)
                    <div class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Halaman {{ $page->urutan }} ({{ ucfirst($page->tipe) }}): {{ $page->url }}</h3>
                            </div>
                            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                                <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-900">
                                    {{ $page->uniqueIssues->count() }} Masalah Unik Terhitung
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-950">
                                    {{ $page->rawFindings->count() }} Perlu Tinjau (Tidak Masuk IA)
                                </span>
                            </div>
                        </div>

                        <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-situs-show-2-{{ $page->id }}">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <caption id="tabel-situs-show-2-{{ $page->id }}" class="sr-only">Daftar masalah unik aksesibilitas pada halaman {{ $page->url }}</caption>
                                <thead class="bg-white">
                                    <tr>
                                        <th scope="col" class="px-4 py-2.5 text-left font-semibold text-slate-800">Kriteria WCAG</th>
                                        <th scope="col" class="px-4 py-2.5 text-left font-semibold text-slate-800">Selector Elemen Ternormalisasi</th>
                                        <th scope="col" class="px-4 py-2.5 text-left font-semibold text-slate-800">Alat Pendeteksi</th>
                                        <th scope="col" class="px-4 py-2.5 text-left font-semibold text-slate-800">Status Verifikasi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 bg-white">
                                    @forelse ($page->uniqueIssues as $issue)
                                        @php
                                            $latestVerification = $issue->manualVerifications->sortByDesc('id')->first();
                                            $verLabel = match ($latestVerification?->hasil) {
                                                'benar_masalah' => ['Benar Masalah', 'bg-red-100 text-red-900'],
                                                'positif_palsu' => ['Positif Palsu', 'bg-emerald-100 text-emerald-900'],
                                                'menunggu' => ['Menunggu Verifikasi', 'bg-amber-100 text-amber-950'],
                                                default => ['Belum Disampel', 'bg-slate-200 text-slate-800'],
                                            };
                                        @endphp
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $issue->kriteria_wcag }}</td>
                                            <td class="px-4 py-2.5 font-mono text-xs text-slate-800 break-all">{{ $issue->selector_norm }}</td>
                                            <td class="px-4 py-2.5">
                                                <div class="flex flex-wrap gap-1.5">
                                                    @if ($issue->terdeteksi_axe)
                                                        <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-900 text-xs font-semibold">axe</span>
                                                    @endif
                                                    @if ($issue->terdeteksi_wave)
                                                        <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-900 text-xs font-semibold">WAVE</span>
                                                    @endif
                                                    @if ($issue->terdeteksi_equal_access)
                                                        <span class="px-2 py-0.5 rounded bg-teal-100 text-teal-900 text-xs font-semibold">Equal Access</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-4 py-2.5">
                                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $verLabel[1] }}">
                                                    {{ $verLabel[0] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-4 text-center text-slate-700">Tidak ada masalah unik WCAG A/AA tercatat pada halaman ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="bg-white border border-slate-200 rounded-lg p-5 text-sm text-slate-700">Belum ada halaman terdaftar.</div>
                @endforelse
            </section>
        </div>
    </div>
</x-app-layout>
