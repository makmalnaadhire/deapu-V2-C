@php
    $fmtStat = static fn (?float $v, int $dec = 3): string => $v !== null ? number_format(round($v, $dec, PHP_ROUND_HALF_UP), $dec, ',', '.') : '-';
    $fmtP = static fn (?float $p): string => $p === null ? '-' : ($p < 0.0001 ? '< 0,0001' : number_format(round($p, 4, PHP_ROUND_HALF_UP), 4, ',', '.'));
@endphp

<x-app-layout>
    <x-slot name="title">Statistik</x-slot>

    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">Analisis Statistik Inferensial &amp; Reliabilitas Instrumen</h1>
                <p class="mt-1 text-sm text-slate-700">
                    Pengujian non-parametrik (Wilcoxon, Kruskal-Wallis, Kendall W, Spearman) pada &alpha; = 0,05 serta uji validitas butir-total &amp; Alfa Cronbach (&ge; 0,70).
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('statistik.ekspor-spss', array_filter(['jenis' => 'situs', 'snapshot_id' => $activeSnapshot?->id])) }}"
                   class="inline-flex items-center px-3.5 py-2 rounded-md bg-blue-800 text-xs sm:text-sm font-semibold text-white hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                    Ekspor Dataset Siap SPSS/JASP (CSV): Situs
                </a>
                <a href="{{ route('statistik.ekspor-spss', ['jenis' => 'survei']) }}"
                   class="inline-flex items-center px-3.5 py-2 rounded-md border border-blue-800 bg-white text-xs sm:text-sm font-semibold text-blue-900 hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                    Ekspor Dataset SPSS/JASP: Butir Survei
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($snapshots->isNotEmpty())
                <section aria-label="Pemilih snapshot statistik" class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm">
                    <form method="GET" action="{{ route('statistik.index') }}" class="flex flex-wrap items-center gap-3">
                        <label for="snapshot_id" class="text-sm font-semibold text-slate-800">Snapshot Evaluasi:</label>
                        <select id="snapshot_id" name="snapshot_id" class="rounded-md border-control text-sm text-slate-900">
                            @foreach ($snapshots as $snap)
                                <option value="{{ $snap->id }}" @selected($activeSnapshot && $activeSnapshot->id === $snap->id)>{{ $snap->nama }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="inline-flex items-center rounded-control bg-ink text-paper hover:bg-ink-soft text-sm px-3 py-2 font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">Tampilkan</button>
                    </form>
                </section>
            @endif

            <!-- 1. Wilcoxon & 2. Kendall W -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <section aria-labelledby="judul-wilcoxon" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 space-y-3">
                    <h2 id="judul-wilcoxon" class="text-base font-bold text-slate-900">1. Uji Wilcoxon Bertanda (Performa Seluler vs Komputer)</h2>
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm pt-1">
                        <div class="rounded bg-slate-50 border border-slate-200 p-3">
                            <dt class="text-xs font-semibold text-slate-700">Pasangan (n / efektif)</dt>
                            <dd class="mt-1 font-bold text-slate-900">{{ $wilcoxon['n_total'] }} / {{ $wilcoxon['n_efektif'] }}</dd>
                        </div>
                        <div class="rounded bg-slate-50 border border-slate-200 p-3">
                            <dt class="text-xs font-semibold text-slate-700">Statistik W</dt>
                            <dd class="mt-1 font-bold text-slate-900">{{ $fmtStat($wilcoxon['w_stat'], 1) }}</dd>
                        </div>
                        <div class="rounded bg-slate-50 border border-slate-200 p-3">
                            <dt class="text-xs font-semibold text-slate-700">Statistik Z</dt>
                            <dd class="mt-1 font-bold text-slate-900">{{ $fmtStat($wilcoxon['z_stat'], 3) }}</dd>
                        </div>
                        <div class="rounded bg-slate-50 border border-slate-200 p-3">
                            <dt class="text-xs font-semibold text-slate-700">p-value (&alpha; = 0,05)</dt>
                            <dd class="mt-1 font-bold text-blue-900">{{ $fmtP($wilcoxon['p_value']) }}</dd>
                        </div>
                    </dl>
                    <p class="text-sm font-medium {{ $wilcoxon['signifikan'] ? 'text-emerald-900' : 'text-slate-800' }}">
                        <strong>Keputusan:</strong> {{ $wilcoxon['keputusan'] }}
                    </p>
                </section>

                <section aria-labelledby="judul-kendall" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 space-y-3">
                    <h2 id="judul-kendall" class="text-base font-bold text-slate-900">2. Konkordansi Kendall W (Keselarasan Peringkat 3 Alat Audit)</h2>
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm pt-1">
                        <div class="rounded bg-slate-50 border border-slate-200 p-3">
                            <dt class="text-xs font-semibold text-slate-700">Objek Situs (n)</dt>
                            <dd class="mt-1 font-bold text-slate-900">{{ $kendallW['n_objek'] }} (m = {{ $kendallW['m_penilai'] }})</dd>
                        </div>
                        <div class="rounded bg-slate-50 border border-slate-200 p-3">
                            <dt class="text-xs font-semibold text-slate-700">Kendall W</dt>
                            <dd class="mt-1 font-bold text-slate-900">{{ $fmtStat($kendallW['w_stat'], 3) }}</dd>
                        </div>
                        <div class="rounded bg-slate-50 border border-slate-200 p-3">
                            <dt class="text-xs font-semibold text-slate-700">&chi;&sup2; (df = {{ $kendallW['df'] }})</dt>
                            <dd class="mt-1 font-bold text-slate-900">{{ $fmtStat($kendallW['chi_square'], 3) }}</dd>
                        </div>
                        <div class="rounded bg-slate-50 border border-slate-200 p-3">
                            <dt class="text-xs font-semibold text-slate-700">p-value (&alpha; = 0,05)</dt>
                            <dd class="mt-1 font-bold text-blue-900">{{ $fmtP($kendallW['p_value']) }}</dd>
                        </div>
                    </dl>
                    <p class="text-sm font-medium {{ $kendallW['signifikan'] ? 'text-emerald-900' : 'text-slate-800' }}">
                        <strong>Keputusan:</strong> {{ $kendallW['keputusan'] }}
                    </p>
                </section>
            </div>

            <!-- 3. Kruskal-Wallis Antar 4 Wilayah -->
            <section aria-labelledby="judul-kw" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h2 id="judul-kw" class="text-base font-bold text-slate-900">3. Uji Kruskal-Wallis H (Perbandingan Antar 4 Wilayah: PPU, KUKAR, BPN, SMD)</h2>
                </div>
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-statistik-index-1">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="tabel-statistik-index-1" class="sr-only">Tabel hasil uji Kruskal-Wallis antar 4 wilayah penyangga IKN</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Variabel Indeks</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">n</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">df</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Statistik H</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">p-value</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Keputusan (&alpha; = 0,05)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach (['ia' => 'Indeks Aksesibilitas (IA)', 'ip' => 'Indeks Performa (IP)', 'ipp' => 'Indeks Prioritas Perbaikan (IPP)'] as $key => $label)
                                @php $kw = $kruskalWallis[$key]; @endphp
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $label }}</td>
                                    <td class="px-4 py-3 text-right text-slate-800">{{ $kw['n'] }}</td>
                                    <td class="px-4 py-3 text-right text-slate-800">{{ $kw['df'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ $fmtStat($kw['h_stat'], 3) }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-blue-900">{{ $fmtP($kw['p_value']) }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $kw['keputusan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 4. Korelasi Spearman (Indeks Teknis vs Usability) -->
            <section aria-labelledby="judul-spearman" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 space-y-2">
                    <h2 id="judul-spearman" class="text-base font-bold text-slate-900">4. Korelasi Peringkat Spearman (Indeks Teknis vs Indeks Usability)</h2>
                    @if ($spearman['ia_vs_iu']['peringatan_sampel_kecil'])
                        <div class="rounded-md border border-amber-400 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-950">
                            {{ $spearman['ia_vs_iu']['peringatan_sampel_kecil'] }}
                        </div>
                    @endif
                </div>
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-statistik-index-2">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="tabel-statistik-index-2" class="sr-only">Tabel hasil korelasi Spearman antara indeks teknis dan usability</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Pasangan Variabel</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">n</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Spearman &rho;</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Statistik t</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">p-value</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Keputusan (&alpha; = 0,05)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ([
                                'ia_vs_iu' => 'Indeks Aksesibilitas (IA) vs Indeks Usability (IU)',
                                'ip_vs_iu' => 'Indeks Performa (IP) vs Indeks Usability (IU)',
                                'ipp_teknis_vs_iu' => 'IPP Teknis vs Indeks Usability (IU)',
                            ] as $sKey => $sLabel)
                                @php $sp = $spearman[$sKey]; @endphp
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $sLabel }}</td>
                                    <td class="px-4 py-3 text-right text-slate-800">{{ $sp['n'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ $fmtStat($sp['rho'], 3) }}</td>
                                    <td class="px-4 py-3 text-right text-slate-800">{{ $fmtStat($sp['t_stat'], 3) }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-blue-900">{{ $fmtP($sp['p_value']) }}
                                        @if ($sp['metode_p'])
                                            <span class="block text-xs font-normal text-mid-gray">{{ $sp['metode_p'] === 'eksak' ? 'eksak' : 'pendekatan t' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-800">{{ $sp['keputusan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 5. Reliabilitas Alfa Cronbach & Korelasi Butir-Total -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @foreach ([
                    ['title' => '5A. Heuristik Nielsen (18 Butir)', 'note' => 'Seluruh butir berskala searah positif (1–5).', 'data' => $reliabilityNielsen, 'prefix' => 'N'],
                    ['title' => '5B. System Usability Scale / SUS (10 Butir)', 'note' => 'Butir genap (pernyataan negatif) telah disearahkan (6 − nilai) sebelum uji reliabilitas.', 'data' => $reliabilitySus, 'prefix' => 'SUS'],
                ] as $instrument)
                    @php $rel = $instrument['data']; @endphp
                    <section class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200 space-y-1">
                            <h2 class="text-base font-bold text-slate-900">{{ $instrument['title'] }}</h2>
                            <p class="text-xs text-slate-700">{{ $instrument['note'] }}</p>
                            <div class="pt-1 flex flex-wrap items-center gap-3 text-sm">
                                <span>Responden Valid (n): <strong>{{ $rel['n_responden'] }}</strong></span>
                                <span>Alfa Cronbach: <strong class="text-blue-900">{{ $fmtStat($rel['cronbach_alpha'], 3) }}</strong></span>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $rel['reliabel'] ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-950' }}">
                                    {{ $rel['keputusan'] }}
                                </span>
                            </div>
                        </div>

                        <div class="overflow-x-auto max-h-96 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-statistik-index-3-{{ $loop->index }}">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <caption id="tabel-statistik-index-3-{{ $loop->index }}" class="sr-only">Tabel korelasi butir-total {{ $instrument['title'] }}</caption>
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Butir</th>
                                        <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">Mean</th>
                                        <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">SD</th>
                                        <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">r Butir-Total Terkoreksi</th>
                                        <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">r Butir-Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 bg-white">
                                    @forelse ($rel['item_total'] as $item)
                                        <tr>
                                            <td class="px-3 py-2 font-semibold text-slate-900">{{ $instrument['prefix'] }}{{ $item['nomor_butir'] }}</td>
                                            <td class="px-3 py-2 text-right text-slate-800">{{ $fmtStat($item['mean'], 2) }}</td>
                                            <td class="px-3 py-2 text-right text-slate-800">{{ $fmtStat($item['sd'], 2) }}</td>
                                            <td class="px-3 py-2 text-right font-bold text-slate-900">{{ $fmtStat($item['r_butir_total_terkoreksi'], 3) }}</td>
                                            <td class="px-3 py-2 text-right text-slate-800">{{ $fmtStat($item['r_butir_total'], 3) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-3 py-4 text-center text-slate-700">{{ $rel['keputusan'] }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
