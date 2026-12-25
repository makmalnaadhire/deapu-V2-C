@php
    $fmtStat = static fn (?float $v, int $dec = 3): string => $v !== null ? number_format(round($v, $dec, PHP_ROUND_HALF_UP), $dec, ',', '.') : '-';
    $fmtP = static fn (?float $p): string => $p === null ? '-' : ($p < 0.0001 ? '< 0,0001' : number_format(round($p, 4, PHP_ROUND_HALF_UP), 4, ',', '.'));
@endphp

<x-app-layout>
    <x-slot name="title">Statistik</x-slot>

    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Analisis Statistik Inferensial &amp; Reliabilitas Instrumen</h1>
                <p class="mt-1 text-sm text-mid-gray">
                    Pengujian non-parametrik (Wilcoxon, Kruskal-Wallis, Kendall W, Spearman) pada &alpha; = 0,05 serta uji validitas butir-total &amp; Alfa Cronbach (&ge; 0,70).
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('statistik.ekspor-spss', array_filter(['jenis' => 'situs', 'snapshot_id' => $activeSnapshot?->id])) }}"
                   class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-3.5 rounded-control bg-brand text-xs sm:text-sm font-semibold text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                    Ekspor Dataset Siap SPSS/JASP (CSV): Situs
                </a>
                <a href="{{ route('statistik.ekspor-spss', ['jenis' => 'survei']) }}"
                   class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-3.5 rounded-control border border-brand bg-paper text-xs sm:text-sm font-semibold text-brand hover:bg-brand-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                    Ekspor Dataset SPSS/JASP: Butir Survei
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($snapshots->isNotEmpty())
                <section aria-label="Pemilih snapshot statistik" class="bg-paper border border-hairline rounded-card p-4">
                    <form method="GET" action="{{ route('statistik.index') }}" class="flex flex-wrap items-center gap-3">
                        <label for="snapshot_id" class="text-sm font-semibold text-ink">Snapshot Evaluasi:</label>
                        <select id="snapshot_id" name="snapshot_id" class="rounded-control border-control text-sm text-ink">
                            @foreach ($snapshots as $snap)
                                <option value="{{ $snap->id }}" @selected($activeSnapshot && $activeSnapshot->id === $snap->id)>{{ $snap->nama }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control bg-brand text-paper hover:bg-brand-strong text-sm px-3 font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Tampilkan</button>
                    </form>
                </section>
            @endif

            <!-- 1. Wilcoxon & 2. Kendall W -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <section aria-labelledby="judul-wilcoxon" class="bg-paper border border-hairline rounded-card p-6 space-y-3">
                    <h2 id="judul-wilcoxon" class="text-base font-semibold text-ink">1. Uji Wilcoxon Bertanda (Performa Seluler vs Komputer)</h2>
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm pt-1">
                        <div class="rounded bg-surface-alt border border-hairline p-3">
                            <dt class="text-xs font-semibold text-mid-gray">Pasangan (n / efektif)</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $wilcoxon['n_total'] }} / {{ $wilcoxon['n_efektif'] }}</dd>
                        </div>
                        <div class="rounded bg-surface-alt border border-hairline p-3">
                            <dt class="text-xs font-semibold text-mid-gray">Statistik W</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $fmtStat($wilcoxon['w_stat'], 1) }}</dd>
                        </div>
                        <div class="rounded bg-surface-alt border border-hairline p-3">
                            <dt class="text-xs font-semibold text-mid-gray">Statistik Z</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $fmtStat($wilcoxon['z_stat'], 3) }}</dd>
                        </div>
                        <div class="rounded bg-surface-alt border border-hairline p-3">
                            <dt class="text-xs font-semibold text-mid-gray">p-value (&alpha; = 0,05)</dt>
                            <dd class="mt-1 font-semibold text-brand">{{ $fmtP($wilcoxon['p_value']) }}</dd>
                        </div>
                    </dl>
                    <p class="text-sm font-medium {{ $wilcoxon['signifikan'] ? 'text-pass' : 'text-ink' }}">
                        <strong>Keputusan:</strong> {{ $wilcoxon['keputusan'] }}
                    </p>
                </section>

                <section aria-labelledby="judul-kendall" class="bg-paper border border-hairline rounded-card p-6 space-y-3">
                    <h2 id="judul-kendall" class="text-base font-semibold text-ink">2. Konkordansi Kendall W (Keselarasan Peringkat 3 Alat Audit)</h2>
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm pt-1">
                        <div class="rounded bg-surface-alt border border-hairline p-3">
                            <dt class="text-xs font-semibold text-mid-gray">Objek Situs (n)</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $kendallW['n_objek'] }} (m = {{ $kendallW['m_penilai'] }})</dd>
                        </div>
                        <div class="rounded bg-surface-alt border border-hairline p-3">
                            <dt class="text-xs font-semibold text-mid-gray">Kendall W</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $fmtStat($kendallW['w_stat'], 3) }}</dd>
                        </div>
                        <div class="rounded bg-surface-alt border border-hairline p-3">
                            <dt class="text-xs font-semibold text-mid-gray">&chi;&sup2; (df = {{ $kendallW['df'] }})</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $fmtStat($kendallW['chi_square'], 3) }}</dd>
                        </div>
                        <div class="rounded bg-surface-alt border border-hairline p-3">
                            <dt class="text-xs font-semibold text-mid-gray">p-value (&alpha; = 0,05)</dt>
                            <dd class="mt-1 font-semibold text-brand">{{ $fmtP($kendallW['p_value']) }}</dd>
                        </div>
                    </dl>
                    <p class="text-sm font-medium {{ $kendallW['signifikan'] ? 'text-pass' : 'text-ink' }}">
                        <strong>Keputusan:</strong> {{ $kendallW['keputusan'] }}
                    </p>
                </section>
            </div>

            <!-- 3. Kruskal-Wallis Antar 4 Wilayah -->
            <section aria-labelledby="judul-kw" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline">
                    <h2 id="judul-kw" class="text-base font-semibold text-ink">3. Uji Kruskal-Wallis H (Perbandingan Antar 4 Wilayah: PPU, KUKAR, BPN, SMD)</h2>
                </div>
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-statistik-index-1">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-statistik-index-1" class="sr-only">Tabel hasil uji Kruskal-Wallis antar 4 wilayah penyangga IKN</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Variabel Indeks</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">n</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">df</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Statistik H</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">p-value</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Keputusan (&alpha; = 0,05)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @foreach (['ia' => 'Indeks Aksesibilitas (IA)', 'ip' => 'Indeks Performa (IP)', 'ipp' => 'Indeks Prioritas Perbaikan (IPP)'] as $key => $label)
                                @php $kw = $kruskalWallis[$key]; @endphp
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-ink">{{ $label }}</td>
                                    <td class="px-4 py-3 text-right text-ink">{{ $kw['n'] }}</td>
                                    <td class="px-4 py-3 text-right text-ink">{{ $kw['df'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-ink">{{ $fmtStat($kw['h_stat'], 3) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-brand">{{ $fmtP($kw['p_value']) }}</td>
                                    <td class="px-4 py-3 text-ink">{{ $kw['keputusan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 4. Korelasi Spearman (Indeks Teknis vs Usability) -->
            <section aria-labelledby="judul-spearman" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline space-y-2">
                    <h2 id="judul-spearman" class="text-base font-semibold text-ink">4. Korelasi Peringkat Spearman (Indeks Teknis vs Indeks Usability)</h2>
                    @if ($spearman['ia_vs_iu']['peringatan_sampel_kecil'])
                        <div class="rounded-control border border-warning bg-warning-bg px-3 py-2 text-xs font-semibold text-warning">
                            {{ $spearman['ia_vs_iu']['peringatan_sampel_kecil'] }}
                        </div>
                    @endif
                </div>
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-statistik-index-2">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-statistik-index-2" class="sr-only">Tabel hasil korelasi Spearman antara indeks teknis dan usability</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Pasangan Variabel</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">n</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Spearman &rho;</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Statistik t</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">p-value</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Keputusan (&alpha; = 0,05)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @foreach ([
                                'ia_vs_iu' => 'Indeks Aksesibilitas (IA) vs Indeks Usability (IU)',
                                'ip_vs_iu' => 'Indeks Performa (IP) vs Indeks Usability (IU)',
                                'ipp_teknis_vs_iu' => 'IPP Teknis vs Indeks Usability (IU)',
                            ] as $sKey => $sLabel)
                                @php $sp = $spearman[$sKey]; @endphp
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-ink">{{ $sLabel }}</td>
                                    <td class="px-4 py-3 text-right text-ink">{{ $sp['n'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-ink">{{ $fmtStat($sp['rho'], 3) }}</td>
                                    <td class="px-4 py-3 text-right text-ink">{{ $fmtStat($sp['t_stat'], 3) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-brand">{{ $fmtP($sp['p_value']) }}
                                        @if ($sp['metode_p'])
                                            <span class="block text-xs font-normal text-mid-gray">{{ $sp['metode_p'] === 'eksak' ? 'eksak' : 'pendekatan t' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-ink">{{ $sp['keputusan'] }}</td>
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
                    <section class="bg-paper border border-hairline rounded-card overflow-hidden">
                        <div class="px-5 py-4 border-b border-hairline space-y-1">
                            <h2 class="text-base font-semibold text-ink">{{ $instrument['title'] }}</h2>
                            <p class="text-xs text-mid-gray">{{ $instrument['note'] }}</p>
                            <div class="pt-1 flex flex-wrap items-center gap-3 text-sm">
                                <span>Responden Valid (n): <strong>{{ $rel['n_responden'] }}</strong></span>
                                <span>Alfa Cronbach: <strong class="text-brand">{{ $fmtStat($rel['cronbach_alpha'], 3) }}</strong></span>
                                <span class="inline-flex items-center rounded-control px-2.5 py-0.5 text-xs font-semibold {{ $rel['reliabel'] ? 'bg-pass-bg text-pass' : 'bg-warning-bg text-warning' }}">
                                    {{ $rel['keputusan'] }}
                                </span>
                            </div>
                        </div>

                        <div class="overflow-x-auto max-h-96 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-statistik-index-3-{{ $loop->index }}">
                            <table class="min-w-full divide-y divide-hairline text-xs">
                                <caption id="tabel-statistik-index-3-{{ $loop->index }}" class="sr-only">Tabel korelasi butir-total {{ $instrument['title'] }}</caption>
                                <thead class="bg-surface-alt">
                                    <tr>
                                        <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Butir</th>
                                        <th scope="col" class="px-3 py-2 text-right font-semibold text-ink">Mean</th>
                                        <th scope="col" class="px-3 py-2 text-right font-semibold text-ink">SD</th>
                                        <th scope="col" class="px-3 py-2 text-right font-semibold text-ink">r Butir-Total Terkoreksi</th>
                                        <th scope="col" class="px-3 py-2 text-right font-semibold text-ink">r Butir-Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-hairline bg-paper">
                                    @forelse ($rel['item_total'] as $item)
                                        <tr>
                                            <td class="px-3 py-2 font-semibold text-ink">{{ $instrument['prefix'] }}{{ $item['nomor_butir'] }}</td>
                                            <td class="px-3 py-2 text-right text-ink">{{ $fmtStat($item['mean'], 2) }}</td>
                                            <td class="px-3 py-2 text-right text-ink">{{ $fmtStat($item['sd'], 2) }}</td>
                                            <td class="px-3 py-2 text-right font-semibold text-ink">{{ $fmtStat($item['r_butir_total_terkoreksi'], 3) }}</td>
                                            <td class="px-3 py-2 text-right text-ink">{{ $fmtStat($item['r_butir_total'], 3) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-3 py-4 text-center text-mid-gray">{{ $rel['keputusan'] }}</td>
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
