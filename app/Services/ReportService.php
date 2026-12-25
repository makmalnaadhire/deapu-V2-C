<?php

namespace App\Services;

use App\Models\IndexSnapshot;
use App\Models\SurveyResponse;
use App\Models\Website;
use App\Support\NumberFormatter;
use App\Support\SimpleXlsxBuilder;
use App\Support\SnapshotWarningFormatter;
use Barryvdh\DomPDF\Facade\Pdf;
use League\Csv\Writer;

class ReportService
{
    public function __construct(
        private readonly IndexCalculator $indexCalculator,
        private readonly PriorityService $priorityService,
        private readonly StatisticsService $statisticsService
    ) {}

    /**
     * Kumpulkan seluruh data laporan komprehensif (ringkasan dasbor, 2 kelompok peringkat,
     * situs gagal dimuat, rincian per situs, dan simulasi 4 preset bobot).
     *
     * @return array<string, mixed>
     */
    public function buildReportPayload(IndexSnapshot $snapshot): array
    {
        $snapshot->load([
            'pembuat',
            'websiteScores.website.institution.region',
            'websiteScores.website.pages.lighthouseRuns',
            'websiteScores.website.pages.uniqueIssues',
        ]);

        $scores = $snapshot->websiteScores->whereNotNull('peringkat')->values();
        $penuhScores = $scores->where('jenis_ipp', 'penuh')->sortBy('peringkat')->values();
        $teknisScores = $scores->where('jenis_ipp', 'teknis')->sortBy('peringkat')->values();

        $failedWebsites = Website::query()
            ->with('institution.region')
            ->where('status', 'gagal_dimuat')
            ->orderBy('url')
            ->get();

        $avgIA = $scores->isNotEmpty() ? (float) $scores->avg('ia') : null;
        $avgIP = $scores->isNotEmpty() ? (float) $scores->avg('ip') : null;
        $withIU = $scores->filter(fn ($s) => $s->iu !== null);
        $avgIU = $withIU->isNotEmpty() ? (float) $withIU->avg('iu') : null;

        // Rincian per situs
        $siteDetails = [];
        foreach ($penuhScores->concat($teknisScores) as $score) {
            $site = $score->website;
            $mobileMedians = [];
            $desktopMedians = [];
            $totalUniqueIssues = 0;

            foreach ($site->pages as $page) {
                $totalUniqueIssues += $page->uniqueIssues->count();
                $mRuns = $page->lighthouseRuns->where('perangkat', 'seluler')->pluck('skor')->all();
                $dRuns = $page->lighthouseRuns->where('perangkat', 'komputer')->pluck('skor')->all();
                if ($mRuns !== []) {
                    $mobileMedians[] = $this->indexCalculator->calculateMedian($mRuns);
                }
                if ($dRuns !== []) {
                    $desktopMedians[] = $this->indexCalculator->calculateMedian($dRuns);
                }
            }

            $sSeluler = $mobileMedians !== [] ? array_sum($mobileMedians) / count($mobileMedians) : null;
            $sKomputer = $desktopMedians !== [] ? array_sum($desktopMedians) / count($desktopMedians) : null;
            $validSurveyCount = $site->surveyResponses()->where('is_valid', true)->count();

            $siteDetails[] = [
                'website_id' => $site->id,
                'wilayah_kode' => $site->institution->region->kode,
                'wilayah_nama' => $site->institution->region->nama,
                'instansi' => $site->institution->nama,
                'url' => $site->url,
                'kelompok' => $score->jenis_ipp === 'penuh' ? 'Portal Utama (IPP Penuh)' : 'Perangkat Daerah (IPP Teknis)',
                'jumlah_halaman' => $site->pages->count(),
                'total_masalah_unik' => $totalUniqueIssues,
                'rata_masalah_per_halaman' => (float) $score->nilai_akses_mentah,
                'seluler_mean' => $sSeluler,
                'komputer_mean' => $sKomputer,
                'responden_valid' => $site->disurvei ? $validSurveyCount : null,
                'ia' => (float) $score->ia,
                'ip' => (float) $score->ip,
                'iu' => $score->iu !== null ? (float) $score->iu : null,
                'ipp' => (float) $score->ipp,
                'peringkat' => (int) $score->peringkat,
                'tingkatan' => (int) $score->tingkatan,
                'label_tingkatan' => PriorityService::tierLabel((int) $score->tingkatan),
            ];
        }

        // Simulasi sensitivitas 4 preset wajib pada Kelompok A (Portal Utama)
        $presets = [
            'setara' => ['label' => 'Setara (1/3 : 1/3 : 1/3)', 'w' => [1.0 / 3.0, 1.0 / 3.0, 1.0 / 3.0]],
            'dominan_aksesibilitas' => ['label' => 'Dominan Aksesibilitas (0,60 / 0,20 / 0,20)', 'w' => [0.60, 0.20, 0.20]],
            'dominan_performa' => ['label' => 'Dominan Performa (0,20 / 0,60 / 0,20)', 'w' => [0.20, 0.60, 0.20]],
            'dominan_usability' => ['label' => 'Dominan Usability (0,20 / 0,20 / 0,60)', 'w' => [0.20, 0.20, 0.60]],
        ];

        $simulations = [];
        foreach ($presets as $key => $preset) {
            $items = [];
            foreach ($penuhScores as $sc) {
                $ippSim = $this->indexCalculator->calculateIPP(
                    (float) $sc->ia,
                    (float) $sc->ip,
                    (float) ($sc->iu ?? 0.0),
                    $preset['w'][0],
                    $preset['w'][1],
                    $preset['w'][2]
                );

                $items[] = [
                    'website_id' => $sc->website_id,
                    'instansi' => $sc->website->institution->nama,
                    'wilayah' => $sc->website->institution->region->kode,
                    'peringkat_awal' => (int) $sc->peringkat,
                    'ipp_awal' => (float) $sc->ipp,
                    'ipp' => $ippSim,
                ];
            }

            $rankedSim = $this->priorityService->rankGroup($items);
            foreach ($rankedSim as &$rItem) {
                $rItem['delta'] = $rItem['peringkat_awal'] - $rItem['peringkat'];
            }
            unset($rItem);

            $simulations[$key] = [
                'label' => $preset['label'],
                'rows' => $rankedSim,
            ];
        }

        return [
            'snapshot' => $snapshot,
            'active_count' => Website::query()->where('status', 'aktif')->count(),
            'ranked_count' => $scores->count(),
            'unranked_sites' => $this->unrankedSites($snapshot),
            'failed_websites' => $failedWebsites,
            'avg_ia' => $avgIA,
            'avg_ip' => $avgIP,
            'avg_iu' => $avgIU,
            'tier_distribution' => [
                1 => $scores->where('tingkatan', 1)->count(),
                2 => $scores->where('tingkatan', 2)->count(),
                3 => $scores->where('tingkatan', 3)->count(),
            ],
            'penuh_scores' => $penuhScores,
            'teknis_scores' => $teknisScores,
            'site_details' => $siteDetails,
            'simulations' => $simulations,
        ];
    }

    /**
     * Situs aktif yang tidak diperingkat menurut catatan peringatan snapshot, dilengkapi data
     * situsnya bila URL dalam pesan masih terdaftar.
     *
     * @return list<array{wilayah: string, instansi: string, url: string, status: string, jumlah_halaman: ?int, pesan: string}>
     */
    private function unrankedSites(IndexSnapshot $snapshot): array
    {
        $rows = [];
        foreach (SnapshotWarningFormatter::pesanTidakDiperingkat($snapshot->catatan_peringatan) as $pesan) {
            $url = preg_match('/\((https?:\/\/[^\s)]+)\)/i', $pesan, $match) === 1 ? $match[1] : '';
            $site = $url !== ''
                ? Website::query()->with('institution.region')->withCount('pages')->where('url', $url)->first()
                : null;

            $rows[] = [
                'wilayah' => $site?->institution->region->kode ?? '-',
                'instansi' => $site?->institution->nama ?? '-',
                'url' => $url !== '' ? $url : '-',
                'status' => $site?->status ?? '',
                'jumlah_halaman' => $site?->pages_count,
                'pesan' => $pesan,
            ];
        }

        return $rows;
    }

    /**
     * Ekspor Laporan PDF menggunakan DomPDF.
     */
    public function generatePdfBytes(IndexSnapshot $snapshot): string
    {
        $payload = $this->buildReportPayload($snapshot);

        return Pdf::loadView('pdf.laporan', $payload)
            ->setPaper('a4', 'portrait')
            ->output();
    }

    /**
     * Ekspor Laporan Excel (.xlsx) multi-lembar kerja.
     */
    public function generateXlsxBytes(IndexSnapshot $snapshot): string
    {
        $payload = $this->buildReportPayload($snapshot);
        $builder = new SimpleXlsxBuilder();

        // Sheet 1: Portal Utama (IPP Penuh)
        $sheet1 = [[
            'Peringkat', 'Wilayah', 'Instansi', 'URL Situs',
            'Rata Masalah/Hal (x)', 'IA', 'IP', 'IU', 'IPP Penuh', 'Tingkatan', 'Label Tingkatan',
        ]];
        foreach ($payload['penuh_scores'] as $sc) {
            $sheet1[] = [
                (int) $sc->peringkat,
                $sc->website->institution->region->kode,
                $sc->website->institution->nama,
                $sc->website->url,
                NumberFormatter::format((float) $sc->nilai_akses_mentah),
                NumberFormatter::format((float) $sc->ia),
                NumberFormatter::format((float) $sc->ip),
                NumberFormatter::format($sc->iu !== null ? (float) $sc->iu : null),
                NumberFormatter::format((float) $sc->ipp),
                (int) $sc->tingkatan,
                PriorityService::tierLabel((int) $sc->tingkatan),
            ];
        }
        $builder->addSheet('Portal Utama IPP Penuh', $sheet1);

        // Sheet 2: Perangkat Daerah (IPP Teknis)
        $sheet2 = [[
            'Peringkat', 'Wilayah', 'Instansi', 'URL Situs',
            'Rata Masalah/Hal (x)', 'IA', 'IP', 'IPP Teknis', 'Tingkatan', 'Label Tingkatan',
        ]];
        foreach ($payload['teknis_scores'] as $sc) {
            $sheet2[] = [
                (int) $sc->peringkat,
                $sc->website->institution->region->kode,
                $sc->website->institution->nama,
                $sc->website->url,
                NumberFormatter::format((float) $sc->nilai_akses_mentah),
                NumberFormatter::format((float) $sc->ia),
                NumberFormatter::format((float) $sc->ip),
                NumberFormatter::format((float) $sc->ipp),
                (int) $sc->tingkatan,
                PriorityService::tierLabel((int) $sc->tingkatan),
            ];
        }
        $builder->addSheet('Perangkat Daerah Teknis', $sheet2);

        // Sheet 3: Rincian Terolah Lengkap
        $sheet3 = [[
            'Wilayah', 'Instansi', 'URL Situs', 'Kelompok', 'Jumlah Halaman',
            'Total Masalah Unik', 'Rata Masalah/Hal', 'Median Seluler', 'Median Komputer',
            'Responden Survei Valid', 'IA', 'IP', 'IU', 'IPP', 'Peringkat', 'Tingkatan',
        ]];
        foreach ($payload['site_details'] as $detail) {
            $sheet3[] = [
                $detail['wilayah_kode'],
                $detail['instansi'],
                $detail['url'],
                $detail['kelompok'],
                $detail['jumlah_halaman'],
                $detail['total_masalah_unik'],
                NumberFormatter::format($detail['rata_masalah_per_halaman']),
                NumberFormatter::format($detail['seluler_mean']),
                NumberFormatter::format($detail['komputer_mean']),
                $detail['responden_valid'] ?? '-',
                NumberFormatter::format($detail['ia']),
                NumberFormatter::format($detail['ip']),
                NumberFormatter::format($detail['iu']),
                NumberFormatter::format($detail['ipp']),
                $detail['peringkat'],
                $detail['label_tingkatan'],
            ];
        }
        $builder->addSheet('Rincian Situs Terolah', $sheet3);

        // Sheet 4: Situs Gagal Dimuat (Dikecualikan)
        $sheet4 = [['Wilayah', 'Instansi', 'URL Situs', 'Status', 'Alasan Status', 'Tanggal Cek']];
        foreach ($payload['failed_websites'] as $failed) {
            $sheet4[] = [
                $failed->institution->region->kode,
                $failed->institution->nama,
                $failed->url,
                'Gagal Dimuat (Dikecualikan)',
                $failed->alasan_status ?? '-',
                optional($failed->tanggal_cek)->format('Y-m-d') ?? '-',
            ];
        }
        $builder->addSheet('Situs Gagal Dimuat', $sheet4);

        // Sheet 5: Situs aktif yang tidak diperingkat karena data belum lengkap
        $sheet5 = [['Wilayah', 'Instansi', 'URL Situs', 'Keterangan']];
        foreach ($payload['unranked_sites'] as $unranked) {
            $sheet5[] = [$unranked['wilayah'], $unranked['instansi'], $unranked['url'], $unranked['pesan']];
        }
        $builder->addSheet('Situs Tidak Diperingkat', $sheet5);

        return $builder->toBinary();
    }

    /**
     * Ekspor CSV ringkasan seluruh skor indeks dan situs gagal dimuat menggunakan league/csv.
     */
    public function generateSummaryCsv(IndexSnapshot $snapshot): string
    {
        $payload = $this->buildReportPayload($snapshot);

        $csv = Writer::createFromString();
        $csv->setOutputBOM(Writer::BOM_UTF8);
        $csv->insertOne([
            'kelompok_ipp',
            'peringkat',
            'kode_wilayah',
            'nama_instansi',
            'url_situs',
            'status_situs',
            'jumlah_halaman',
            'rata_masalah_unik',
            'skor_seluler',
            'skor_komputer',
            'ia',
            'ip',
            'iu',
            'ipp',
            'tingkatan',
            'label_tingkatan',
            'catatan_status',
        ]);

        foreach ($payload['site_details'] as $detail) {
            $csv->insertOne([
                $detail['kelompok'],
                $detail['peringkat'],
                $detail['wilayah_kode'],
                $detail['instansi'],
                $detail['url'],
                'aktif',
                $detail['jumlah_halaman'],
                NumberFormatter::format($detail['rata_masalah_per_halaman']),
                NumberFormatter::format($detail['seluler_mean']),
                NumberFormatter::format($detail['komputer_mean']),
                NumberFormatter::format($detail['ia']),
                NumberFormatter::format($detail['ip']),
                NumberFormatter::format($detail['iu']),
                NumberFormatter::format($detail['ipp']),
                $detail['tingkatan'],
                $detail['label_tingkatan'],
                '',
            ]);
        }

        foreach ($payload['unranked_sites'] as $unranked) {
            $csv->insertOne([
                'Dikecualikan',
                '',
                $unranked['wilayah'],
                $unranked['instansi'],
                $unranked['url'],
                $unranked['status'],
                $unranked['jumlah_halaman'] ?? '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'Tidak Diperingkat',
                $unranked['pesan'],
            ]);
        }

        foreach ($payload['failed_websites'] as $failed) {
            $csv->insertOne([
                'Dikecualikan',
                '',
                $failed->institution->region->kode,
                $failed->institution->nama,
                $failed->url,
                'gagal_dimuat',
                $failed->pages()->count(),
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'Dikecualikan',
                (string) ($failed->alasan_status ?? ''),
            ]);
        }

        return $csv->toString();
    }

    /**
     * Ekspor Dataset Mentah Siap-SPSS/JASP (CSV numerik titik desimal presisi penuh tanpa pembulatan, tanpa PII).
     *
     * @param  'situs'|'survei'  $type
     */
    public function generateSpssCsv(?IndexSnapshot $snapshot, string $type = 'situs'): string
    {
        $csv = Writer::createFromString();

        if ($type === 'survei') {
            $headers = [
                'responden_id', 'website_id', 'kode_wilayah', 'perangkat_num', 'perangkat',
                'tugas1', 'tugas2', 'tugas3',
            ];
            for ($i = 1; $i <= 18; $i++) {
                $headers[] = "n{$i}";
            }
            for ($i = 1; $i <= 10; $i++) {
                $headers[] = "sus{$i}";
            }
            for ($i = 1; $i <= 10; $i++) {
                $headers[] = "sus{$i}_searah";
            }
            $headers[] = 'skor_sus';
            $headers[] = 'rerata_nielsen';
            $csv->insertOne($headers);

            $responses = SurveyResponse::query()
                ->where('is_valid', true)
                ->with(['website.institution.region', 'answers'])
                ->orderBy('id')
                ->get();

            foreach ($responses as $resp) {
                $nMap = $resp->answers->where('instrumen', 'nielsen')->pluck('nilai', 'nomor_butir')->all();
                $sMap = $resp->answers->where('instrumen', 'sus')->pluck('nilai', 'nomor_butir')->all();
                if (count($nMap) !== 18 || count($sMap) !== 10) {
                    continue;
                }

                $susRaw = [];
                for ($i = 1; $i <= 10; $i++) {
                    $susRaw[] = (int) $sMap[$i];
                }
                $susAligned = $this->statisticsService->alignSusDirection($susRaw);
                $susScore = $this->indexCalculator->calculateSUS($sMap);

                $nValues = [];
                for ($i = 1; $i <= 18; $i++) {
                    $nValues[] = (int) $nMap[$i];
                }
                $nMean = array_sum($nValues) / 18.0;

                $row = [
                    $resp->id,
                    $resp->website_id,
                    $resp->website->institution->region->kode,
                    $resp->perangkat === 'seluler' ? 1 : 2,
                    $resp->perangkat,
                    $resp->tugas1 ? 1 : 0,
                    $resp->tugas2 ? 1 : 0,
                    $resp->tugas3 ? 1 : 0,
                ];
                foreach ($nValues as $v) {
                    $row[] = $v;
                }
                foreach ($susRaw as $v) {
                    $row[] = $v;
                }
                foreach ($susAligned as $v) {
                    $row[] = (int) $v;
                }
                $row[] = $susScore;
                $row[] = $nMean;

                $csv->insertOne($row);
            }

            return $csv->toString();
        }

        // Dataset situs (untuk Wilcoxon, Kruskal-Wallis, Kendall W, Spearman di SPSS/JASP)
        $regionCodeNumMap = ['PPU' => 1, 'KUKAR' => 2, 'BPN' => 3, 'SMD' => 4];
        $csv->insertOne([
            'website_id',
            'kode_wilayah',
            'wilayah_num',
            'nama_instansi',
            'url_situs',
            'jenis_situs',
            'disurvei',
            'status_situs',
            'jumlah_halaman',
            'masalah_axe',
            'masalah_wave',
            'masalah_equal_access',
            'masalah_unik_total',
            'rata_masalah_per_halaman',
            'skor_seluler_mean',
            'skor_komputer_mean',
            'ia',
            'ip',
            'iu',
            'ipp',
            'jenis_ipp',
            'peringkat',
            'tingkatan',
        ]);

        $scoreMap = $snapshot
            ? $snapshot->websiteScores()->get()->keyBy('website_id')
            : collect();

        $websites = Website::query()
            ->with(['institution.region', 'pages.uniqueIssues', 'pages.lighthouseRuns'])
            ->orderBy('id')
            ->get();

        foreach ($websites as $site) {
            $axeCount = 0;
            $waveCount = 0;
            $eaCount = 0;
            $uniqueTotal = 0;
            $mobileMedians = [];
            $desktopMedians = [];

            foreach ($site->pages as $page) {
                $uniqueTotal += $page->uniqueIssues->count();
                $axeCount += $page->uniqueIssues->where('terdeteksi_axe', true)->count();
                $waveCount += $page->uniqueIssues->where('terdeteksi_wave', true)->count();
                $eaCount += $page->uniqueIssues->where('terdeteksi_equal_access', true)->count();

                $mRuns = $page->lighthouseRuns->where('perangkat', 'seluler')->pluck('skor')->all();
                $dRuns = $page->lighthouseRuns->where('perangkat', 'komputer')->pluck('skor')->all();
                if ($mRuns !== []) {
                    $mobileMedians[] = $this->indexCalculator->calculateMedian($mRuns);
                }
                if ($dRuns !== []) {
                    $desktopMedians[] = $this->indexCalculator->calculateMedian($dRuns);
                }
            }

            $sSeluler = $mobileMedians !== [] ? array_sum($mobileMedians) / count($mobileMedians) : '';
            $sKomputer = $desktopMedians !== [] ? array_sum($desktopMedians) / count($desktopMedians) : '';
            $score = $scoreMap->get($site->id);
            $kodeWilayah = $site->institution->region->kode;

            $csv->insertOne([
                $site->id,
                $kodeWilayah,
                $regionCodeNumMap[$kodeWilayah] ?? 0,
                $site->institution->nama,
                $site->url,
                $site->jenis,
                $site->disurvei ? 1 : 0,
                $site->status,
                $site->pages->count(),
                $axeCount,
                $waveCount,
                $eaCount,
                $uniqueTotal,
                $score ? $score->nilai_akses_mentah : ($site->pages->isNotEmpty() ? $uniqueTotal / $site->pages->count() : ''),
                $sSeluler,
                $sKomputer,
                $score ? $score->ia : '',
                $score ? $score->ip : '',
                ($score && $score->iu !== null) ? $score->iu : '',
                $score ? $score->ipp : '',
                $score ? $score->jenis_ipp : '',
                $score ? $score->peringkat : '',
                $score ? $score->tingkatan : '',
            ]);
        }

        return $csv->toString();
    }
}
