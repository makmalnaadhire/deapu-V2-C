<?php

namespace App\Services;

use App\Models\AuditImport;
use App\Models\LighthouseRun;
use App\Models\Page;
use App\Models\RawFinding;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Models\Website;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ImportService
{
    public const AUDIT_HEADERS = [
        'url_halaman',
        'alat',
        'rule_id',
        'kriteria_wcag',
        'level',
        'dampak',
        'selector_elemen',
        'deskripsi',
        'tipe',
    ];

    public const LIGHTHOUSE_HEADERS = [
        'url_halaman',
        'perangkat',
        'percobaan',
        'skor_performa',
        'fcp_s',
        'lcp_s',
        'tbt_ms',
        'cls',
        'versi_lighthouse',
        'tanggal_uji',
    ];

    public const SURVEY_HEADERS = [
        'url_situs',
        'perangkat',
        'tugas1',
        'tugas2',
        'tugas3',
        'n1', 'n2', 'n3', 'n4', 'n5', 'n6', 'n7', 'n8', 'n9',
        'n10', 'n11', 'n12', 'n13', 'n14', 'n15', 'n16', 'n17', 'n18',
        'sus1', 'sus2', 'sus3', 'sus4', 'sus5', 'sus6', 'sus7', 'sus8', 'sus9', 'sus10',
    ];

    public function __construct(
        private readonly UrlNormalizer $urlNormalizer,
        private readonly SelectorNormalizer $selectorNormalizer,
        private readonly DeduplicationService $deduplicationService
    ) {}

    /**
     * Pratinjau dan validasi per baris untuk berkas CSV Audit Aksesibilitas.
     *
     * @return array<string, mixed>
     */
    public function previewAudit(string $filePath, string $fileName): array
    {
        $parsed = $this->parseCsv($filePath, self::AUDIT_HEADERS);

        if ($parsed['header_error'] !== null) {
            return $this->errorPreview('audit', $fileName, $parsed['header_error']);
        }

        $pagesByNorm = Page::query()
            ->select(['id', 'url', 'url_norm'])
            ->get()
            ->keyBy('url_norm');

        $validRows = [];
        $rejectedRows = [];
        $warnings = [];

        foreach ($parsed['rows'] as $rowMeta) {
            $line = $rowMeta['line'];
            $data = $rowMeta['data'];
            $errors = [];

            $urlRaw = trim($data['url_halaman'] ?? '');
            $alat = strtolower(trim($data['alat'] ?? ''));
            $ruleId = trim($data['rule_id'] ?? '');
            $kriteria = trim($data['kriteria_wcag'] ?? '');
            $levelRaw = trim($data['level'] ?? '');
            $dampak = trim($data['dampak'] ?? '');
            $selector = trim($data['selector_elemen'] ?? '');
            $deskripsi = trim($data['deskripsi'] ?? '');
            $tipe = strtolower(trim($data['tipe'] ?? ''));

            if ($urlRaw === '') {
                $errors[] = 'Kolom url_halaman kosong.';
            }
            if ($alat === '') {
                $errors[] = 'Kolom alat kosong.';
            } elseif (! in_array($alat, ['axe', 'wave', 'equal_access'], true)) {
                $errors[] = "Nilai alat '{$alat}' tidak valid (harus axe, wave, atau equal_access).";
            }
            if ($selector === '') {
                $errors[] = 'Kolom selector_elemen kosong.';
            }
            if ($tipe === '') {
                $errors[] = 'Kolom tipe kosong.';
            } elseif (! in_array($tipe, ['pelanggaran', 'perlu_tinjau'], true)) {
                $errors[] = "Nilai tipe '{$tipe}' tidak valid (harus pelanggaran atau perlu_tinjau).";
            }

            $level = $this->normalizeLevel($levelRaw);
            if ($level === null) {
                $errors[] = "Nilai level '{$levelRaw}' tidak valid (harus A, AA, AAA, atau lainnya).";
            }

            $matchedPage = null;
            if ($urlRaw !== '') {
                $urlNorm = $this->urlNormalizer->normalize($urlRaw);
                $matchedPage = $pagesByNorm->get($urlNorm);
                if (! $matchedPage) {
                    $errors[] = "URL halaman '{$urlRaw}' tidak cocok dengan data pada tabel halaman.";
                }
            }

            if ($errors !== []) {
                $rejectedRows[] = [
                    'baris' => $line,
                    'ringkasan' => $urlRaw !== '' ? $urlRaw : '(URL kosong)',
                    'alasan' => implode(' ', $errors),
                ];

                continue;
            }

            $selectorNorm = $this->selectorNormalizer->normalize($selector);
            $isCounted = DeduplicationService::shouldCount($level, $tipe, $kriteria);

            $validRows[] = [
                'baris' => $line,
                'page_id' => $matchedPage->id,
                'url_halaman' => $matchedPage->url,
                'alat' => $alat,
                'rule_id' => $ruleId !== '' ? $ruleId : null,
                'kriteria_wcag' => $kriteria !== '' ? $kriteria : null,
                'level' => $level,
                'dampak' => $dampak !== '' ? $dampak : null,
                'selector' => $selector,
                'selector_norm' => $selectorNorm,
                'tipe' => $tipe,
                'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
                'is_counted' => $isCounted,
            ];
        }

        $notCountedCount = count(array_filter($validRows, static fn (array $r): bool => ! $r['is_counted']));
        if ($notCountedCount > 0) {
            $warnings[] = "{$notCountedCount} baris valid berstatus perlu_tinjau, level AAA/lainnya, atau tanpa kriteria WCAG sehingga disimpan dengan is_counted = false (tidak masuk perhitungan IA).";
        }

        return [
            'jenis' => 'audit',
            'nama_berkas' => $fileName,
            'header_error' => null,
            'total_baris' => count($parsed['rows']),
            'jumlah_valid' => count($validRows),
            'jumlah_ditolak' => count($rejectedRows),
            'valid_rows' => $validRows,
            'rejected_rows' => $rejectedRows,
            'warnings' => $warnings,
        ];
    }

    /**
     * Simpan impor audit valid ke raw_findings dan jalankan DeduplicationService secara otomatis.
     *
     * @return array<string, mixed>
     */
    public function commitAudit(string $filePath, string $fileName, int $userId): array
    {
        $preview = $this->previewAudit($filePath, $fileName);

        if ($preview['header_error'] !== null) {
            throw new InvalidArgumentException($preview['header_error']);
        }

        return DB::transaction(function () use ($preview, $fileName, $userId): array {
            $tools = array_values(array_unique(array_column($preview['valid_rows'], 'alat')));
            $importTool = count($tools) === 1 ? $tools[0] : 'gabungan';

            $auditImport = AuditImport::create([
                'alat' => $importTool,
                'nama_berkas' => $fileName,
                'jumlah_valid' => $preview['jumlah_valid'],
                'jumlah_ditolak' => $preview['jumlah_ditolak'],
                'user_id' => $userId,
            ]);

            foreach ($preview['valid_rows'] as $row) {
                RawFinding::create([
                    'audit_import_id' => $auditImport->id,
                    'page_id' => $row['page_id'],
                    'alat' => $row['alat'],
                    'rule_id' => $row['rule_id'],
                    'kriteria_wcag' => $row['kriteria_wcag'],
                    'level' => $row['level'],
                    'dampak' => $row['dampak'],
                    'selector' => $row['selector'],
                    'selector_norm' => $row['selector_norm'],
                    'tipe' => $row['tipe'],
                    'deskripsi' => $row['deskripsi'],
                    'is_counted' => $row['is_counted'],
                ]);
            }

            $uniqueIssuesCount = $this->deduplicationService->syncForImport($auditImport);

            return [
                'audit_import' => $auditImport,
                'jumlah_valid' => $preview['jumlah_valid'],
                'jumlah_ditolak' => $preview['jumlah_ditolak'],
                'unique_issues_count' => $uniqueIssuesCount,
                'warnings' => $preview['warnings'],
            ];
        });
    }

    /**
     * Pratinjau dan validasi per baris untuk berkas CSV Performa Lighthouse.
     *
     * @return array<string, mixed>
     */
    public function previewLighthouse(string $filePath, string $fileName): array
    {
        $parsed = $this->parseCsv($filePath, self::LIGHTHOUSE_HEADERS);

        if ($parsed['header_error'] !== null) {
            return $this->errorPreview('lighthouse', $fileName, $parsed['header_error']);
        }

        $pagesByNorm = Page::query()
            ->select(['id', 'url', 'url_norm'])
            ->get()
            ->keyBy('url_norm');

        $validRows = [];
        $rejectedRows = [];
        $warnings = [];
        $trialsByPageDevice = [];

        foreach ($parsed['rows'] as $rowMeta) {
            $line = $rowMeta['line'];
            $data = $rowMeta['data'];
            $errors = [];

            $urlRaw = trim($data['url_halaman'] ?? '');
            $perangkat = strtolower(trim($data['perangkat'] ?? ''));
            $percobaanRaw = trim($data['percobaan'] ?? '');
            $skor = $this->parseDecimal($data['skor_performa'] ?? '');
            $fcp = $this->parseDecimal($data['fcp_s'] ?? '');
            $lcp = $this->parseDecimal($data['lcp_s'] ?? '');
            $tbt = $this->parseDecimal($data['tbt_ms'] ?? '');
            $cls = $this->parseDecimal($data['cls'] ?? '');
            $versi = trim($data['versi_lighthouse'] ?? '');
            $tanggalRaw = trim($data['tanggal_uji'] ?? '');

            $matchedPage = null;
            if ($urlRaw === '') {
                $errors[] = 'Kolom url_halaman kosong.';
            } else {
                $matchedPage = $pagesByNorm->get($this->urlNormalizer->normalize($urlRaw));
                if (! $matchedPage) {
                    $errors[] = "URL halaman '{$urlRaw}' tidak cocok dengan data pada tabel halaman.";
                }
            }

            if (! in_array($perangkat, ['seluler', 'komputer'], true)) {
                $errors[] = "Nilai perangkat '{$perangkat}' tidak valid (harus seluler atau komputer).";
            }

            if (! preg_match('/^[1-3]$/', $percobaanRaw)) {
                $errors[] = "Nilai percobaan '{$percobaanRaw}' tidak valid (harus bilangan bulat 1, 2, atau 3).";
            }

            if ($skor === null || $skor < 0.0 || $skor > 100.0) {
                $errors[] = 'Nilai skor_performa harus berupa angka pada rentang 0 sampai 100.';
            }

            if ($fcp === null || $fcp < 0.0) {
                $errors[] = 'Nilai fcp_s harus berupa angka >= 0.';
            }
            if ($lcp === null || $lcp < 0.0) {
                $errors[] = 'Nilai lcp_s harus berupa angka >= 0.';
            }
            if ($tbt === null || $tbt < 0.0) {
                $errors[] = 'Nilai tbt_ms harus berupa angka >= 0.';
            }
            if ($cls === null || $cls < 0.0) {
                $errors[] = 'Nilai cls harus berupa angka >= 0.';
            }
            if ($versi === '') {
                $errors[] = 'Kolom versi_lighthouse kosong.';
            }

            $tanggal = null;
            if ($tanggalRaw === '') {
                $errors[] = 'Kolom tanggal_uji kosong.';
            } else {
                try {
                    $tanggal = Carbon::parse($tanggalRaw)->format('Y-m-d');
                } catch (\Throwable) {
                    $errors[] = "Format tanggal_uji '{$tanggalRaw}' tidak valid (gunakan YYYY-MM-DD).";
                }
            }

            if ($errors !== []) {
                $rejectedRows[] = [
                    'baris' => $line,
                    'ringkasan' => $urlRaw !== '' ? $urlRaw : '(URL kosong)',
                    'alasan' => implode(' ', $errors),
                ];

                continue;
            }

            $percobaan = (int) $percobaanRaw;
            $key = "{$matchedPage->id}|{$perangkat}";
            $trialsByPageDevice[$key]['url'] = $matchedPage->url;
            $trialsByPageDevice[$key]['page_id'] = $matchedPage->id;
            $trialsByPageDevice[$key]['perangkat'] = $perangkat;
            $trialsByPageDevice[$key]['trials'][$percobaan] = true;

            $validRows[] = [
                'baris' => $line,
                'page_id' => $matchedPage->id,
                'url_halaman' => $matchedPage->url,
                'perangkat' => $perangkat,
                'percobaan' => $percobaan,
                'skor' => $skor,
                'fcp_s' => $fcp,
                'lcp_s' => $lcp,
                'tbt_ms' => $tbt,
                'cls' => $cls,
                'versi' => $versi,
                'tanggal_uji' => $tanggal,
            ];
        }

        // Periksa kelengkapan 3 percobaan (gabungan data tersimpan + berkas impor saat ini)
        if ($trialsByPageDevice !== []) {
            $pageIds = array_values(array_unique(array_column($trialsByPageDevice, 'page_id')));
            $existingRuns = LighthouseRun::query()
                ->whereIn('page_id', $pageIds)
                ->get(['page_id', 'perangkat', 'percobaan']);

            foreach ($existingRuns as $run) {
                $key = "{$run->page_id}|{$run->perangkat}";
                if (isset($trialsByPageDevice[$key])) {
                    $trialsByPageDevice[$key]['trials'][(int) $run->percobaan] = true;
                }
            }

            foreach ($trialsByPageDevice as $info) {
                $trialCount = count($info['trials']);
                if ($trialCount < 3) {
                    $warnings[] = "Halaman {$info['url']} ({$info['perangkat']}) baru memiliki {$trialCount} dari 3 percobaan Lighthouse; median akan dihitung dari percobaan yang tersedia.";
                }
            }
        }

        return [
            'jenis' => 'lighthouse',
            'nama_berkas' => $fileName,
            'header_error' => null,
            'total_baris' => count($parsed['rows']),
            'jumlah_valid' => count($validRows),
            'jumlah_ditolak' => count($rejectedRows),
            'valid_rows' => $validRows,
            'rejected_rows' => $rejectedRows,
            'warnings' => $warnings,
        ];
    }

    /**
     * Simpan impor Lighthouse valid (idempoten terhadap unique key page_id, perangkat, percobaan).
     *
     * @return array<string, mixed>
     */
    public function commitLighthouse(string $filePath, string $fileName): array
    {
        $preview = $this->previewLighthouse($filePath, $fileName);

        if ($preview['header_error'] !== null) {
            throw new InvalidArgumentException($preview['header_error']);
        }

        return DB::transaction(function () use ($preview): array {
            foreach ($preview['valid_rows'] as $row) {
                LighthouseRun::updateOrCreate(
                    [
                        'page_id' => $row['page_id'],
                        'perangkat' => $row['perangkat'],
                        'percobaan' => $row['percobaan'],
                    ],
                    [
                        'skor' => $row['skor'],
                        'fcp_s' => $row['fcp_s'],
                        'lcp_s' => $row['lcp_s'],
                        'tbt_ms' => $row['tbt_ms'],
                        'cls' => $row['cls'],
                        'versi' => $row['versi'],
                        'tanggal_uji' => $row['tanggal_uji'],
                    ]
                );
            }

            return [
                'jumlah_valid' => $preview['jumlah_valid'],
                'jumlah_ditolak' => $preview['jumlah_ditolak'],
                'warnings' => $preview['warnings'],
            ];
        });
    }

    /**
     * Pratinjau dan validasi per baris untuk berkas CSV Survei Usability (28 butir 1..5).
     *
     * @return array<string, mixed>
     */
    public function previewSurvey(string $filePath, string $fileName): array
    {
        $parsed = $this->parseCsv($filePath, self::SURVEY_HEADERS);

        if ($parsed['header_error'] !== null) {
            return $this->errorPreview('survei', $fileName, $parsed['header_error']);
        }

        $websitesByNorm = [];
        foreach (Website::query()->select(['id', 'url', 'disurvei'])->get() as $site) {
            $websitesByNorm[$this->urlNormalizer->normalize($site->url)] = $site;
        }

        $validRows = [];
        $rejectedRows = [];
        $warnings = [];

        foreach ($parsed['rows'] as $rowMeta) {
            $line = $rowMeta['line'];
            $data = $rowMeta['data'];
            $errors = [];

            $urlRaw = trim($data['url_situs'] ?? '');
            $matchedSite = $urlRaw !== '' ? ($websitesByNorm[$this->urlNormalizer->normalize($urlRaw)] ?? null) : null;

            if ($urlRaw === '') {
                $errors[] = 'Kolom url_situs kosong.';
            } elseif (! $matchedSite) {
                $errors[] = "URL situs '{$urlRaw}' tidak ditemukan pada tabel situs.";
            }

            $perangkat = strtolower(trim($data['perangkat'] ?? ''));
            $perangkatValid = in_array($perangkat, ['seluler', 'komputer'], true);
            if (! $perangkatValid) {
                $errors[] = "Nilai perangkat '{$perangkat}' tidak valid (harus seluler atau komputer).";
            }

            $tugas = [];
            foreach (['tugas1', 'tugas2', 'tugas3'] as $tKey) {
                $boolVal = $this->parseBoolean($data[$tKey] ?? '');
                if ($boolVal === null) {
                    $errors[] = "Kolom {$tKey} harus bernilai 0/1 (atau ya/tidak).";
                } else {
                    $tugas[$tKey] = $boolVal;
                }
            }

            $nielsen = [];
            $sus = [];
            $invalidItems = [];

            for ($i = 1; $i <= 18; $i++) {
                $col = "n{$i}";
                $val = trim($data[$col] ?? '');
                if (! preg_match('/^[1-5]$/', $val)) {
                    $invalidItems[] = $col;
                } else {
                    $nielsen[$i] = (int) $val;
                }
            }

            for ($i = 1; $i <= 10; $i++) {
                $col = "sus{$i}";
                $val = trim($data[$col] ?? '');
                if (! preg_match('/^[1-5]$/', $val)) {
                    $invalidItems[] = $col;
                } else {
                    $sus[$i] = (int) $val;
                }
            }

            if ($invalidItems !== []) {
                $errors[] = 'Butir tidak lengkap atau di luar rentang 1–5: '.implode(', ', $invalidItems).'.';
            }

            if ($errors !== []) {
                $rejectedRows[] = [
                    'baris' => $line,
                    'ringkasan' => $urlRaw !== '' ? $urlRaw : '(URL situs kosong)',
                    'alasan' => implode(' ', $errors),
                    'saveable_invalid' => $matchedSite !== null,
                    'website_id' => $matchedSite?->id,
                    'perangkat' => $perangkatValid ? $perangkat : 'seluler',
                    'tugas1' => $tugas['tugas1'] ?? false,
                    'tugas2' => $tugas['tugas2'] ?? false,
                    'tugas3' => $tugas['tugas3'] ?? false,
                ];

                continue;
            }

            $validRows[] = [
                'baris' => $line,
                'website_id' => $matchedSite->id,
                'url_situs' => $matchedSite->url,
                'perangkat' => $perangkat,
                'tugas1' => $tugas['tugas1'],
                'tugas2' => $tugas['tugas2'],
                'tugas3' => $tugas['tugas3'],
                'nielsen' => $nielsen,
                'sus' => $sus,
            ];
        }

        if ($rejectedRows !== []) {
            $countInvalid = count($rejectedRows);
            $warnings[] = "Terdapat {$countInvalid} baris responden survei tidak lengkap atau tidak valid. Baris tersebut ditandai is_valid = false dan dikecualikan dari kalkulasi Indeks Usability (IU).";
        }

        return [
            'jenis' => 'survei',
            'nama_berkas' => $fileName,
            'header_error' => null,
            'total_baris' => count($parsed['rows']),
            'jumlah_valid' => count($validRows),
            'jumlah_ditolak' => count($rejectedRows),
            'valid_rows' => $validRows,
            'rejected_rows' => $rejectedRows,
            'warnings' => $warnings,
        ];
    }

    /**
     * Simpan impor survei (valid dengan 28 jawaban, tidak lengkap dicatat is_valid = false tanpa PII/IP).
     *
     * @return array<string, mixed>
     */
    public function commitSurvey(string $filePath, string $fileName): array
    {
        $preview = $this->previewSurvey($filePath, $fileName);

        if ($preview['header_error'] !== null) {
            throw new InvalidArgumentException($preview['header_error']);
        }

        return DB::transaction(function () use ($preview): array {
            $recordedInvalid = 0;

            foreach ($preview['valid_rows'] as $row) {
                $response = SurveyResponse::create([
                    'website_id' => $row['website_id'],
                    'sumber' => 'impor',
                    'perangkat' => $row['perangkat'],
                    'tugas1' => $row['tugas1'],
                    'tugas2' => $row['tugas2'],
                    'tugas3' => $row['tugas3'],
                    'is_valid' => true,
                    'alasan_tidak_valid' => null,
                ]);

                $answerRecords = [];
                foreach ($row['nielsen'] as $nomor => $nilai) {
                    $answerRecords[] = [
                        'survey_response_id' => $response->id,
                        'instrumen' => 'nielsen',
                        'nomor_butir' => $nomor,
                        'nilai' => $nilai,
                    ];
                }
                foreach ($row['sus'] as $nomor => $nilai) {
                    $answerRecords[] = [
                        'survey_response_id' => $response->id,
                        'instrumen' => 'sus',
                        'nomor_butir' => $nomor,
                        'nilai' => $nilai,
                    ];
                }

                SurveyAnswer::insert($answerRecords);
            }

            foreach ($preview['rejected_rows'] as $row) {
                if (! empty($row['saveable_invalid']) && ! empty($row['website_id'])) {
                    SurveyResponse::create([
                        'website_id' => $row['website_id'],
                        'sumber' => 'impor',
                        'perangkat' => $row['perangkat'],
                        'tugas1' => $row['tugas1'],
                        'tugas2' => $row['tugas2'],
                        'tugas3' => $row['tugas3'],
                        'is_valid' => false,
                        'alasan_tidak_valid' => mb_substr($row['alasan'], 0, 255),
                    ]);
                    $recordedInvalid++;
                }
            }

            return [
                'jumlah_valid' => $preview['jumlah_valid'],
                'jumlah_ditolak' => $preview['jumlah_ditolak'],
                'jumlah_tercatat_tidak_valid' => $recordedInvalid,
                'warnings' => $preview['warnings'],
            ];
        });
    }

    /**
     * @param  list<string>  $requiredHeaders
     * @return array{header_error: ?string, rows: list<array{line: int, data: array<string, string>}>}
     */
    private function parseCsv(string $filePath, array $requiredHeaders): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            return [
                'header_error' => 'Berkas CSV tidak dapat dibaca.',
                'rows' => [],
            ];
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return [
                'header_error' => 'Gagal membuka berkas CSV.',
                'rows' => [],
            ];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [
                'header_error' => 'Berkas CSV kosong.',
                'rows' => [],
            ];
        }

        $firstLineClean = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = substr_count((string) $firstLineClean, ';') > substr_count((string) $firstLineClean, ',') ? ';' : ',';
        rewind($handle);

        $rawHeaders = fgetcsv($handle, 0, $delimiter);
        if ($rawHeaders === false) {
            fclose($handle);

            return [
                'header_error' => 'Header berkas CSV tidak ditemukan.',
                'rows' => [],
            ];
        }

        $headers = array_map(static function ($header, int $index): string {
            $value = (string) $header;
            if ($index === 0) {
                $value = (string) preg_replace('/^\xEF\xBB\xBF/', '', $value);
            }

            return strtolower(trim($value));
        }, $rawHeaders, array_keys($rawHeaders));

        $missingHeaders = array_values(array_diff($requiredHeaders, $headers));
        if ($missingHeaders !== []) {
            fclose($handle);

            return [
                'header_error' => 'Header CSV tidak sesuai templat baku. Kolom wajib yang hilang: '.implode(', ', $missingHeaders).'.',
                'rows' => [],
            ];
        }

        $rows = [];
        $lineNumber = 1;

        while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;

            // Lewati baris kosong sepenuhnya
            $allEmpty = true;
            foreach ($values as $v) {
                if (trim((string) $v) !== '') {
                    $allEmpty = false;
                    break;
                }
            }
            if ($allEmpty) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $idx => $colName) {
                if ($colName === '') {
                    continue;
                }
                $assoc[$colName] = isset($values[$idx]) ? (string) $values[$idx] : '';
            }

            $rows[] = [
                'line' => $lineNumber,
                'data' => $assoc,
            ];
        }

        fclose($handle);

        return [
            'header_error' => null,
            'rows' => $rows,
        ];
    }

    private function normalizeLevel(string $raw): ?string
    {
        if ($raw === '') {
            return 'lainnya';
        }

        $upper = strtoupper($raw);
        if (in_array($upper, ['A', 'AA', 'AAA'], true)) {
            return $upper;
        }

        if (strtolower($raw) === 'lainnya') {
            return 'lainnya';
        }

        return null;
    }

    private function parseDecimal(string $raw): ?float
    {
        $clean = str_replace(',', '.', trim($raw));
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        return (float) $clean;
    }

    private function parseBoolean(string $raw): ?bool
    {
        $val = strtolower(trim($raw));

        if (in_array($val, ['1', 'true', 'ya', 'yes', 'berhasil'], true)) {
            return true;
        }
        if (in_array($val, ['0', 'false', 'tidak', 'no', 'gagal'], true)) {
            return false;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function errorPreview(string $jenis, string $fileName, string $headerError): array
    {
        return [
            'jenis' => $jenis,
            'nama_berkas' => $fileName,
            'header_error' => $headerError,
            'total_baris' => 0,
            'jumlah_valid' => 0,
            'jumlah_ditolak' => 0,
            'valid_rows' => [],
            'rejected_rows' => [],
            'warnings' => [],
        ];
    }
}
