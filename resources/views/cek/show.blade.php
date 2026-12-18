@php
    $parsedHost = parse_url($scan->url, PHP_URL_HOST) ?: $scan->url;
    $safeTargetHref = preg_match('#^https?://#i', (string) $scan->url) === 1 ? $scan->url : '#';
    $shareUrl = route('cek.show', ['uuid' => $scan->uuid]);
    $strategyLabel = $scan->strategy === 'desktop' ? 'Komputer' : 'Seluler';

    $describeScore = static function (?int $score): array {
        if ($score === null) {
            return [
                'label' => 'Tidak Tersedia',
                'badge_class' => 'bg-canvas text-mid-gray border border-hairline',
                'bar_class' => 'bg-mid-gray',
                'icon' => 'minus',
            ];
        }
        if ($score >= 90) {
            return [
                'label' => 'Baik (90-100)',
                'badge_class' => 'bg-pass-bg text-pass border border-pass',
                'bar_class' => 'bg-pass',
                'icon' => 'check',
            ];
        }
        if ($score >= 50) {
            return [
                'label' => 'Perlu Perbaikan (50-89)',
                'badge_class' => 'bg-warning-bg text-warning border border-warning',
                'bar_class' => 'bg-warning',
                'icon' => 'warning',
            ];
        }

        return [
            'label' => 'Kritis (0-49)',
            'badge_class' => 'bg-fail-bg text-fail border border-fail',
            'bar_class' => 'bg-fail',
            'icon' => 'fail',
        ];
    };

    $scoreCards = [
        [
            'key' => 'performa',
            'label' => 'Performa',
            'score' => $scan->performance_score,
            'meta' => $describeScore($scan->performance_score),
        ],
        [
            'key' => 'aksesibilitas',
            'label' => 'Aksesibilitas',
            'score' => $scan->accessibility_score,
            'meta' => $describeScore($scan->accessibility_score),
        ],
        [
            'key' => 'best_practices',
            'label' => 'Praktik Terbaik (Best Practices)',
            'score' => $scan->best_practices_score,
            'meta' => $describeScore($scan->best_practices_score),
        ],
        [
            'key' => 'seo',
            'label' => 'SEO',
            'score' => $scan->seo_score,
            'meta' => $describeScore($scan->seo_score),
        ],
    ];

    $chartPayload = collect($scoreCards)
        ->map(static fn (array $card): array => [
            'label' => $card['label'],
            'score' => (int) ($card['score'] ?? 0),
            'status' => $card['meta']['label'],
        ])
        ->values()
        ->all();

    $rawMetrics = is_array($scan->metrics_json) ? $scan->metrics_json : [];
    $formatMetricValue = static function (string $key, array $metric): string {
        $numeric = $metric['numeric_value'] ?? null;
        if (is_numeric($numeric)) {
            $val = (float) $numeric;
            if (in_array($key, ['lcp', 'fcp', 'speed_index'], true)) {
                return number_format(round($val / 1000.0, 1, PHP_ROUND_HALF_UP), 1, ',', '.').' dtk';
            }
            if ($key === 'tbt') {
                return number_format(round($val, 0, PHP_ROUND_HALF_UP), 0, ',', '.').' ms';
            }
            if ($key === 'cls') {
                return number_format(round($val, 3, PHP_ROUND_HALF_UP), 3, ',', '.');
            }
        }

        $display = trim((string) ($metric['display_value'] ?? ''));

        return $display !== '' ? $display : 'Tidak tersedia';
    };

    $metricStatusBadge = static function (string $status): array {
        return match ($status) {
            'baik' => ['label' => 'Baik', 'class' => 'bg-pass-bg text-pass border border-pass', 'icon' => 'check'],
            'perlu_perbaikan' => ['label' => 'Perlu Perbaikan', 'class' => 'bg-warning-bg text-warning border border-warning', 'icon' => 'warning'],
            'kritis' => ['label' => 'Kritis', 'class' => 'bg-fail-bg text-fail border border-fail', 'icon' => 'fail'],
            default => ['label' => 'Tidak Tersedia', 'class' => 'bg-canvas text-mid-gray border border-hairline', 'icon' => 'minus'],
        };
    };

    $impactBadgeClass = static function (string $impact): string {
        return match ($impact) {
            'Kritis', 'Serius' => 'bg-fail-bg text-fail border border-fail',
            'Sedang' => 'bg-warning-bg text-warning border border-warning',
            default => 'bg-canvas text-ink border border-hairline',
        };
    };

    $isDesktopStrategy = $scan->strategy === 'desktop';
    $metricKeysOrder = [
        'lcp' => [
            'label' => 'Largest Contentful Paint (LCP)',
            'threshold' => $isDesktopStrategy ? 'Ideal <= 1,2 dtk' : 'Ideal <= 2,5 dtk',
        ],
        'fcp' => [
            'label' => 'First Contentful Paint (FCP)',
            'threshold' => $isDesktopStrategy ? 'Ideal <= 0,9 dtk' : 'Ideal <= 1,8 dtk',
        ],
        'cls' => [
            'label' => 'Cumulative Layout Shift (CLS)',
            'threshold' => 'Ideal <= 0,100',
        ],
        'tbt' => [
            'label' => 'Total Blocking Time (TBT)',
            'threshold' => $isDesktopStrategy ? 'Ideal <= 150 ms' : 'Ideal <= 200 ms',
        ],
        'speed_index' => [
            'label' => 'Speed Index',
            'threshold' => $isDesktopStrategy ? 'Ideal <= 1,3 dtk' : 'Ideal <= 3,4 dtk',
        ],
    ];

    $performanceAudits = is_array($scan->audits_json['performance'] ?? null)
        ? $scan->audits_json['performance']
        : [];
    $accessibilityAudits = is_array($scan->audits_json['accessibility'] ?? null)
        ? $scan->audits_json['accessibility']
        : [];
@endphp

<x-public-scanner-layout :title="'Hasil Evaluasi '.$parsedHost.' | DEAPU'">
    <div x-data="deapuPublicScanResult(@js($shareUrl))" class="space-y-6">
        <section aria-labelledby="judul-hasil-pindai" class="bg-paper border border-hairline rounded-card p-5 sm:p-6">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="inline-flex items-center gap-1.5 rounded-control bg-canvas border border-hairline px-2.5 py-1 font-medium text-ink">
                            @if ($scan->strategy === 'desktop')
                                <svg class="w-3.5 h-3.5 text-mid-gray shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25" />
                                </svg>
                            @else
                                <svg class="w-3.5 h-3.5 text-mid-gray shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                                </svg>
                            @endif
                            <span>{{ $strategyLabel }}</span>
                        </span>
                        <span class="text-mid-gray tabular-nums">
                            Dipindai pada {{ $scan->scanned_at?->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA
                        </span>
                    </div>

                    <h1 id="judul-hasil-pindai"
                        x-ref="judulHasil"
                        tabindex="-1"
                        class="text-2xl sm:text-3xl font-semibold text-ink tracking-tight rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                        Hasil Evaluasi Halaman Publik
                    </h1>

                    <p class="text-sm text-mid-gray break-all">
                        URL Sasaran:
                        <a href="{{ $safeTargetHref }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="font-medium text-ink underline underline-offset-4 hover:text-ink-soft rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            {{ $scan->url }}
                        </a>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <button type="button"
                            @click="copyShareLink"
                            class="min-h-[44px] inline-flex items-center gap-2 px-3.5 py-2 rounded-control border border-hairline bg-paper text-sm font-medium text-ink hover:bg-canvas transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                        <svg class="w-4 h-4 text-mid-gray shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                        </svg>
                        <span x-text="copied ? 'Tautan Hasil Tersalin' : 'Salin Tautan Hasil'">Salin Tautan Hasil</span>
                    </button>
                    <p role="status" class="sr-only" x-text="copied ? 'Tautan hasil sudah disalin ke papan klip.' : ''"></p>
                </div>
            </div>
        </section>

        @if (! $scan->isCompleted())
            <section aria-labelledby="judul-pindai-gagal" class="bg-fail-bg border border-fail text-fail rounded-card p-6 space-y-3">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <div class="space-y-1">
                        <h2 id="judul-pindai-gagal" class="text-base font-semibold">Pemindaian Halaman Gagal Diselesaikan</h2>
                        <p class="text-sm leading-relaxed">
                            {{ $scan->error_message ?: 'Layanan Google PageSpeed Insights tidak mengembalikan data evaluasi untuk URL ini.' }}
                        </p>
                    </div>
                </div>
                <div>
                    <a href="{{ route('cek.index') }}"
                       class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-control bg-ink text-paper hover:bg-ink-soft text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                        Coba Pindai Ulang
                    </a>
                </div>
            </section>
        @else
            <section aria-labelledby="judul-kartu-skor" class="space-y-3">
                <h2 id="judul-kartu-skor" class="text-base font-semibold text-ink tracking-tight">
                    Ringkasan Skor Kategori Lighthouse (Skala 0 sampai 100)
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($scoreCards as $card)
                        <div class="bg-paper border border-hairline rounded-card p-5 flex flex-col justify-between gap-4">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wider text-mid-gray">
                                    {{ $card['label'] }}
                                </p>
                                <div class="mt-2 flex items-baseline gap-1.5">
                                    <span class="text-3xl sm:text-4xl font-semibold text-ink tracking-tight tabular-nums">
                                        {{ $card['score'] ?? '-' }}
                                    </span>
                                    @if ($card['score'] !== null)
                                        <span class="text-sm text-mid-gray tabular-nums">/ 100</span>
                                    @endif
                                </div>
                            </div>

                            <div class="space-y-2.5">
                                @if ($card['score'] !== null)
                                    <div class="w-full bg-canvas border border-hairline rounded-control h-2 overflow-hidden"
                                         aria-hidden="true">
                                        <div class="{{ $card['meta']['bar_class'] }} h-full" style="width: {{ $card['score'] }}%"></div>
                                    </div>
                                @endif

                                <span class="inline-flex items-center gap-1.5 rounded-control px-2.5 py-0.5 text-xs font-medium {{ $card['meta']['badge_class'] }}">
                                    @if ($card['meta']['icon'] === 'check')
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    @elseif ($card['meta']['icon'] === 'warning')
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                        </svg>
                                    @elseif ($card['meta']['icon'] === 'fail')
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                        </svg>
                                    @endif
                                    <span>{{ $card['meta']['label'] }}</span>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <script>
                window.__DEAPU_PUBLIC_SCAN_CHART__ = @json($chartPayload);
            </script>

            <x-accessible-chart
                id="chart-public-scan-scores"
                title="Perbandingan Skor Empat Kategori Evaluasi Lighthouse"
                subtitle="Ambang penilaian Google Lighthouse: 90 sampai 100 (Baik), 50 sampai 89 (Perlu Perbaikan), dan 0 sampai 49 (Kritis)."
                heightClass="h-60">
                <table class="min-w-full divide-y divide-hairline text-sm">
                    <caption class="sr-only">Tabel alternatif skor empat kategori evaluasi Lighthouse</caption>
                    <thead class="bg-surface-alt border-b border-hairline text-xs uppercase tracking-wider text-mid-gray">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left font-medium">Kategori Evaluasi</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Skor (0 sampai 100)</th>
                            <th scope="col" class="px-4 py-3 text-left font-medium">Interpretasi Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline bg-paper">
                        @foreach ($scoreCards as $card)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-ink">{{ $card['label'] }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-ink tabular-nums">{{ $card['score'] ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-mid-gray">{{ $card['meta']['label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-accessible-chart>

            <section aria-labelledby="judul-tab-rincian" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="px-5 pt-5 pb-0 border-b border-hairline bg-surface-alt space-y-3">
                    <h2 id="judul-tab-rincian" class="text-base font-semibold text-ink tracking-tight">
                        Rincian Temuan Evaluasi per Dimensi DEAPU
                    </h2>

                    <div role="tablist"
                         aria-label="Dimensi rincian evaluasi halaman"
                         class="flex flex-wrap gap-2 pb-3">
                        <button type="button"
                                id="tab-btn-performa"
                                role="tab"
                                :aria-selected="(activeTab === 'performa').toString()"
                                :tabindex="activeTab === 'performa' ? 0 : -1"
                                aria-controls="panel-performa"
                                @click="selectTab('performa')"
                                @keydown="onTabKeydown($event, 'performa')"
                                :class="activeTab === 'performa' ? 'bg-ink text-paper border-ink' : 'bg-paper text-ink border-hairline hover:bg-canvas'"
                                class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-control border text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            <span>Performa</span>
                            <span class="rounded-control px-1.5 py-0.5 text-xs tabular-nums"
                                  :class="activeTab === 'performa' ? 'bg-ink-soft text-paper border border-hairline/30' : 'bg-canvas text-mid-gray'">
                                {{ count($performanceAudits) }}
                            </span>
                        </button>

                        <button type="button"
                                id="tab-btn-aksesibilitas"
                                role="tab"
                                :aria-selected="(activeTab === 'aksesibilitas').toString()"
                                :tabindex="activeTab === 'aksesibilitas' ? 0 : -1"
                                aria-controls="panel-aksesibilitas"
                                @click="selectTab('aksesibilitas')"
                                @keydown="onTabKeydown($event, 'aksesibilitas')"
                                :class="activeTab === 'aksesibilitas' ? 'bg-ink text-paper border-ink' : 'bg-paper text-ink border-hairline hover:bg-canvas'"
                                class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-control border text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            <span>Aksesibilitas (WCAG / axe-core)</span>
                            <span class="rounded-control px-1.5 py-0.5 text-xs tabular-nums"
                                  :class="activeTab === 'aksesibilitas' ? 'bg-ink-soft text-paper border border-hairline/30' : 'bg-canvas text-mid-gray'">
                                {{ count($accessibilityAudits) }}
                            </span>
                        </button>

                        <button type="button"
                                id="tab-btn-usability"
                                role="tab"
                                :aria-selected="(activeTab === 'usability').toString()"
                                :tabindex="activeTab === 'usability' ? 0 : -1"
                                aria-controls="panel-usability"
                                @click="selectTab('usability')"
                                @keydown="onTabKeydown($event, 'usability')"
                                :class="activeTab === 'usability' ? 'bg-ink text-paper border-ink' : 'bg-paper text-ink border-hairline hover:bg-canvas'"
                                class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-control border text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            <span>Usability (SUS &amp; Heuristik)</span>
                        </button>
                    </div>
                </div>

                <div id="panel-performa"
                     role="tabpanel"
                     tabindex="0"
                     aria-labelledby="tab-btn-performa"
                     x-show="activeTab === 'performa'"
                     class="p-5 sm:p-6 space-y-6 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink">
                    <div class="space-y-3">
                        <h3 class="text-base font-semibold text-ink tracking-tight">
                            Metrik Core Web Vitals dan Kecepatan Muat
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                            @foreach ($metricKeysOrder as $mKey => $mMeta)
                                @php
                                    $mData = is_array($rawMetrics[$mKey] ?? null) ? $rawMetrics[$mKey] : [];
                                    $mBadge = $metricStatusBadge((string) ($mData['status'] ?? 'tidak_tersedia'));
                                @endphp
                                <div class="bg-surface-alt border border-hairline rounded-card p-4 flex flex-col justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-medium text-mid-gray">{{ $mMeta['label'] }}</p>
                                        <p class="mt-1.5 text-2xl font-semibold text-ink tracking-tight tabular-nums">
                                            {{ $formatMetricValue($mKey, $mData) }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-hairline">
                                        <span class="text-xs text-mid-gray tabular-nums">{{ $mMeta['threshold'] }}</span>
                                        <span class="inline-flex items-center gap-1 rounded-control px-2 py-0.5 text-xs font-medium {{ $mBadge['class'] }}">
                                            <span>{{ $mBadge['label'] }}</span>
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-baseline sm:justify-between gap-1">
                            <h3 class="text-base font-semibold text-ink tracking-tight">
                                Tabel Temuan Perbaikan Performa
                            </h3>
                            <p class="text-xs text-mid-gray tabular-nums">
                                Menampilkan {{ count($performanceAudits) }} temuan prioritas (maksimal 25 audit)
                            </p>
                        </div>

                        @if ($performanceAudits === [])
                            <div class="bg-pass-bg border border-pass text-pass rounded-card p-4 text-sm font-medium">
                                Seluruh audit performa pada halaman ini berstatus lulus tanpa temuan perbaikan tambahan.
                            </div>
                        @else
                            <div class="bg-paper border border-hairline rounded-card overflow-hidden">
                                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-cek-show-1">
                                    <table class="min-w-full divide-y divide-hairline text-sm">
                                        <caption id="tabel-cek-show-1" class="sr-only">Daftar audit performa yang memerlukan perbaikan</caption>
                                        <thead class="bg-surface-alt border-b border-hairline text-xs uppercase tracking-wider text-mid-gray">
                                            <tr>
                                                <th scope="col" class="px-4 py-3 text-left font-medium">Prioritas</th>
                                                <th scope="col" class="px-4 py-3 text-left font-medium">Temuan Audit</th>
                                                <th scope="col" class="px-4 py-3 text-left font-medium">Penjelasan Singkat</th>
                                                <th scope="col" class="px-4 py-3 text-right font-medium">Rincian / Estimasi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-hairline bg-paper">
                                            @foreach ($performanceAudits as $audit)
                                                @php $impact = (string) ($audit['impact'] ?? 'Sedang'); @endphp
                                                <tr class="hover:bg-surface-alt align-top">
                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                        <span class="inline-flex items-center gap-1 rounded-control px-2.5 py-0.5 text-xs font-medium {{ $impactBadgeClass($impact) }}">
                                                            {{ $impact }}
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 font-medium text-ink">
                                                        <div>{{ $audit['title'] ?? $audit['id'] }}</div>
                                                        <div class="mt-0.5 text-xs font-mono text-mid-gray">{{ $audit['id'] ?? '' }}</div>
                                                    </td>
                                                    <td class="px-4 py-3 text-mid-gray leading-relaxed max-w-md">
                                                        {{ ($audit['description'] ?? '') !== '' ? $audit['description'] : 'Periksa rincian sumber daya pada halaman terkait.' }}
                                                    </td>
                                                    <td class="px-4 py-3 text-right font-medium text-ink tabular-nums whitespace-nowrap">
                                                        {{ ($audit['display_value'] ?? '') !== '' ? $audit['display_value'] : '-' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div id="panel-aksesibilitas"
                     role="tabpanel"
                     tabindex="0"
                     aria-labelledby="tab-btn-aksesibilitas"
                     x-show="activeTab === 'aksesibilitas'"
                     x-cloak
                     class="p-5 sm:p-6 space-y-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink">
                    <div class="bg-surface-alt border border-hairline rounded-card p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="space-y-1">
                            <p class="text-sm font-semibold text-ink">
                                Skor Aksesibilitas Otomatis (axe-core melalui Lighthouse):
                                <span class="tabular-nums">{{ $scan->accessibility_score ?? '-' }} / 100</span>
                            </p>
                            <p class="text-xs text-mid-gray leading-relaxed">
                                Pemeriksaan otomatis mendeteksi pelanggaran kode terstruktur terhadap kriteria WCAG 2.1. Pengujian manual menggunakan pembaca layar dan navigasi papan ketik tetap diperlukan untuk menjamin aksesibilitas penuh.
                            </p>
                        </div>
                        <span class="self-start sm:self-center shrink-0 inline-flex items-center rounded-control px-3 py-1 text-xs font-medium tabular-nums bg-paper border border-hairline text-ink">
                            {{ count($accessibilityAudits) }} pelanggaran terdeteksi
                        </span>
                    </div>

                    <div class="space-y-3">
                        <h3 class="text-base font-semibold text-ink tracking-tight">
                            Daftar Pelanggaran Aksesibilitas
                        </h3>

                        @if ($accessibilityAudits === [])
                            <div class="bg-pass-bg border border-pass text-pass rounded-card p-4 text-sm font-medium">
                                Tidak ditemukan pelanggaran aksesibilitas otomatis dari mesin axe-core pada pemindaian halaman ini.
                            </div>
                        @else
                            <div class="bg-paper border border-hairline rounded-card overflow-hidden">
                                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-cek-show-2">
                                    <table class="min-w-full divide-y divide-hairline text-sm">
                                        <caption id="tabel-cek-show-2" class="sr-only">Daftar pelanggaran aksesibilitas WCAG yang terdeteksi otomatis</caption>
                                        <thead class="bg-surface-alt border-b border-hairline text-xs uppercase tracking-wider text-mid-gray">
                                            <tr>
                                                <th scope="col" class="px-4 py-3 text-left font-medium">Dampak</th>
                                                <th scope="col" class="px-4 py-3 text-left font-medium">Judul Pelanggaran</th>
                                                <th scope="col" class="px-4 py-3 text-left font-medium">Deskripsi Singkat</th>
                                                <th scope="col" class="px-4 py-3 text-right font-medium">Elemen</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-hairline bg-paper">
                                            @foreach ($accessibilityAudits as $violation)
                                                @php $vImpact = (string) ($violation['impact'] ?? 'Sedang'); @endphp
                                                <tr class="hover:bg-surface-alt align-top">
                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                        <span class="inline-flex items-center gap-1 rounded-control px-2.5 py-0.5 text-xs font-medium {{ $impactBadgeClass($vImpact) }}">
                                                            {{ $vImpact }}
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 font-medium text-ink">
                                                        <div>{{ $violation['title'] ?? $violation['id'] }}</div>
                                                        <div class="mt-0.5 text-xs font-mono text-mid-gray">{{ $violation['id'] ?? '' }}</div>
                                                    </td>
                                                    <td class="px-4 py-3 text-mid-gray leading-relaxed max-w-lg">
                                                        {{ ($violation['description'] ?? '') !== '' ? $violation['description'] : 'Periksa struktur semantik dan atribut ARIA elemen terkait.' }}
                                                    </td>
                                                    <td class="px-4 py-3 text-right font-medium text-ink tabular-nums whitespace-nowrap">
                                                        @if (isset($violation['items_count']) && $violation['items_count'] !== null)
                                                            {{ $violation['items_count'] }} elemen
                                                        @elseif (($violation['display_value'] ?? '') !== '')
                                                            {{ $violation['display_value'] }}
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div id="panel-usability"
                     role="tabpanel"
                     tabindex="0"
                     aria-labelledby="tab-btn-usability"
                     x-show="activeTab === 'usability'"
                     x-cloak
                     class="p-5 sm:p-6 space-y-6 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink">
                    <div class="bg-surface-alt border border-hairline rounded-card p-5 space-y-2.5">
                        <h3 class="text-base font-semibold text-ink tracking-tight">
                            Mengapa Usability Tidak Dapat Dinilai Otomatis Hanya dari URL?
                        </h3>
                        <p class="text-sm text-ink leading-relaxed">
                            Berbeda dengan waktu muat halaman atau kelengkapan atribut HTML, dimensi <strong>Usability (ketergunaan)</strong> mengukur sejauh mana manusia nyata dapat memahami informasi dan menuntaskan tugas layanan publik tanpa kebingungan.
                        </p>
                        <p class="text-sm text-mid-gray leading-relaxed">
                            Dalam metodologi DEAPU, penilaian Usability yang sahih wajib menggabungkan kuesioner <strong>System Usability Scale (SUS, 10 butir)</strong> dari responden warga serta evaluasi <strong>Heuristik Nielsen (18 butir)</strong> setelah mencoba skenario tugas nyata pada portal. Tidak ada pemindai URL otomatis yang dapat menggantikan pengalaman kognitif responden tersebut.
                        </p>
                    </div>

                    <div class="space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-ink tracking-tight">
                                    Daftar Periksa Mandiri Cepat (Inspeksi Awal Mahasiswa)
                                </h3>
                                <p class="mt-0.5 text-xs text-mid-gray">
                                    Alat bantu pengamatan yang berjalan di peramban Anda. Isian tidak disimpan ke server dan bukan pengganti skor SUS responden.
                                </p>
                            </div>

                            <div class="flex items-center gap-3">
                                <span aria-live="polite" class="inline-flex items-center rounded-control bg-canvas border border-hairline px-3 py-1.5 text-xs font-semibold text-ink tabular-nums">
                                    Terpenuhi: <span class="mx-1" x-text="checkedCount">0</span> / <span class="ms-1" x-text="checklist.length">8</span>
                                </span>
                                <button type="button"
                                        @click="resetChecklist"
                                        class="min-h-[44px] inline-flex items-center px-3 py-2 rounded-control border border-hairline bg-paper text-xs font-medium text-ink hover:bg-canvas transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                    Atur Ulang
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <template x-for="item in checklist" :key="item.id">
                                <label :for="`cek-mandiri-${item.id}`"
                                       :class="item.checked ? 'border-ink bg-surface-alt' : 'border-hairline bg-paper hover:bg-canvas'"
                                       class="min-h-[44px] flex items-start gap-3 p-4 border rounded-card transition focus-within:ring-2 focus-within:ring-ink focus-within:ring-offset-2">
                                    <input :id="`cek-mandiri-${item.id}`"
                                           type="checkbox"
                                           x-model="item.checked"
                                           class="mt-0.5 rounded-control border-control text-ink focus:ring-ink">
                                    <span class="min-w-0 space-y-1">
                                        <span class="block text-xs font-medium uppercase tracking-wider text-mid-gray" x-text="item.heuristic"></span>
                                        <span class="block text-sm text-ink leading-relaxed" x-text="item.label"></span>
                                    </span>
                                </label>
                            </template>
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-public-scanner-layout>
