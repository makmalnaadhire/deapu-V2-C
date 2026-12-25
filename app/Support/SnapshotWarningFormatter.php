<?php

namespace App\Support;

class SnapshotWarningFormatter
{
    /**
     * Label Bahasa Indonesia & tingkat keparahan untuk kode jenis peringatan yang dikenal.
     *
     * @var array<string, array{label: string, severity: 'fail'|'warning'}>
     */
    private const TYPE_METADATA = [
        'gagal_dimuat' => [
            'label' => 'Gagal Dimuat',
            'severity' => 'fail',
        ],
        'tidak_diperingkat' => [
            'label' => 'Tidak Diperingkat',
            'severity' => 'warning',
        ],
        'percobaan_kurang' => [
            'label' => 'Percobaan Kurang',
            'severity' => 'warning',
        ],
        'data_tidak_lengkap' => [
            'label' => 'Data Tidak Lengkap',
            'severity' => 'warning',
        ],
        'halaman_kurang' => [
            'label' => 'Halaman Kurang',
            'severity' => 'warning',
        ],
        'ia_seragam' => [
            'label' => 'IA Seragam',
            'severity' => 'warning',
        ],
        'survei_kosong' => [
            'label' => 'Survei Kosong',
            'severity' => 'warning',
        ],
    ];

    /**
     * Kunci pesan utama yang diprioritaskan saat menormalisasi item berbentuk array asosiatif.
     *
     * @var list<string>
     */
    private const MESSAGE_KEYS = [
        'pesan',
        'message',
        'keterangan',
        'deskripsi',
        'teks',
        'text',
    ];

    /**
     * Kunci jenis/kategori peringatan yang dikenali.
     *
     * @var list<string>
     */
    private const TYPE_KEYS = [
        'jenis',
        'tipe',
        'type',
        'kategori',
        'category',
    ];

    /**
     * Kunci metadata internal yang tidak perlu ditampilkan sebagai teks mentah jika pesan utama sudah ada.
     *
     * @var list<string>
     */
    private const INTERNAL_META_KEYS = [
        'website_id',
        'page_id',
        'snapshot_id',
        'id',
    ];

    /**
     * Normalisasi catatan_peringatan (baik string, daftar string, daftar array asosiatif,
     * maupun array bersarang) menjadi daftar terstruktur yang aman dirender oleh Blade.
     *
     * @return list<array{
     *     jenis: ?string,
     *     label: ?string,
     *     severity: 'fail'|'warning',
     *     pesan: string,
     *     detail: list<string>
     * }>
     */
    public static function normalize(mixed $warnings): array
    {
        if ($warnings === null || $warnings === '' || $warnings === []) {
            return [];
        }

        if (! is_array($warnings)) {
            $text = self::scalarToString($warnings);

            return $text !== ''
                ? [self::makeEntry(null, $text)]
                : [];
        }

        // Jika level teratas adalah satu objek asosiatif (bukan list)
        if (! array_is_list($warnings)) {
            if (self::hasAnyKey($warnings, self::MESSAGE_KEYS) || self::hasAnyKey($warnings, self::TYPE_KEYS)) {
                return self::normalizeItem($warnings);
            }

            $entries = [];
            foreach ($warnings as $groupKey => $groupValue) {
                $fallbackType = is_string($groupKey) && trim($groupKey) !== '' ? trim($groupKey) : null;
                foreach (self::normalizeItem($groupValue, $fallbackType) as $entry) {
                    $entries[] = $entry;
                }
            }

            return $entries;
        }

        $entries = [];
        foreach ($warnings as $item) {
            foreach (self::normalizeItem($item) as $entry) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * Kelompokkan daftar peringatan yang sudah dinormalisasi berdasarkan kategori badge
     * agar tampilan dasbor dan snapshot tetap ringkas saat jumlah halaman banyak.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     severity: 'fail'|'warning',
     *     items: list<array{
     *         jenis: ?string,
     *         label: ?string,
     *         severity: 'fail'|'warning',
     *         pesan: string,
     *         detail: list<string>
     *     }>
     * }>
     */
    public static function group(mixed $warnings): array
    {
        $entries = self::normalize($warnings);
        if ($entries === []) {
            return [];
        }

        $grouped = [];
        foreach ($entries as $entry) {
            $groupKey = $entry['jenis'] ?? '_lainnya';

            if (! isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'key' => $groupKey,
                    'label' => $entry['label'] ?? 'Catatan Lainnya',
                    'severity' => $entry['severity'],
                    'items' => [],
                    '_order' => count($grouped),
                ];
            }

            if ($entry['severity'] === 'fail') {
                $grouped[$groupKey]['severity'] = 'fail';
            }

            $grouped[$groupKey]['items'][] = $entry;
        }

        $result = array_values($grouped);

        usort($result, static function (array $a, array $b): int {
            $rankA = $a['severity'] === 'fail' ? 0 : 1;
            $rankB = $b['severity'] === 'fail' ? 0 : 1;

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            return $a['_order'] <=> $b['_order'];
        });

        return array_map(static function (array $group): array {
            unset($group['_order']);

            return $group;
        }, $result);
    }

    /**
     * @return list<array{
     *     jenis: ?string,
     *     label: ?string,
     *     severity: 'fail'|'warning',
     *     pesan: string,
     *     detail: list<string>
     * }>
     */
    private static function normalizeItem(mixed $item, ?string $fallbackType = null): array
    {
        if ($item === null || $item === '' || $item === []) {
            return [];
        }

        if (! is_array($item)) {
            $text = self::scalarToString($item);

            return $text !== ''
                ? [self::makeEntry($fallbackType, $text)]
                : [];
        }

        // Jika item sendiri merupakan daftar bersarang (list), ratakan setiap elemennya
        if (array_is_list($item)) {
            $entries = [];
            foreach ($item as $child) {
                foreach (self::normalizeItem($child, $fallbackType) as $entry) {
                    $entries[] = $entry;
                }
            }

            return $entries;
        }

        // Item adalah array asosiatif
        $type = $fallbackType;
        $usedKeys = [];

        foreach (self::TYPE_KEYS as $typeKey) {
            if (array_key_exists($typeKey, $item) && is_scalar($item[$typeKey])) {
                $candidate = trim((string) $item[$typeKey]);
                if ($candidate !== '') {
                    $type = $candidate;
                }
                $usedKeys[] = $typeKey;
                break;
            }
        }

        $primaryMessage = '';
        $details = [];

        foreach (self::MESSAGE_KEYS as $msgKey) {
            if (! array_key_exists($msgKey, $item)) {
                continue;
            }

            $usedKeys[] = $msgKey;
            $val = $item[$msgKey];

            if (is_array($val)) {
                $flattened = self::flattenToLines($val);
                if ($flattened !== []) {
                    $primaryMessage = array_shift($flattened);
                    $details = array_merge($details, $flattened);
                }
            } else {
                $primaryMessage = self::scalarToString($val);
            }

            if ($primaryMessage !== '') {
                break;
            }
        }

        // Kumpulkan rincian tambahan (jika ada field bersarang non-internal, misal detail/items/catatan)
        $fallbackPairs = [];
        foreach ($item as $key => $value) {
            $keyStr = (string) $key;
            if (in_array($keyStr, $usedKeys, true)) {
                continue;
            }
            if (in_array($keyStr, self::INTERNAL_META_KEYS, true)) {
                continue;
            }

            $formattedKey = self::humanizeKey($keyStr);
            if (is_array($value)) {
                $subLines = self::flattenToLines($value);
                foreach ($subLines as $subLine) {
                    $line = $formattedKey !== '' ? "{$formattedKey}: {$subLine}" : $subLine;
                    if ($primaryMessage !== '') {
                        $details[] = $line;
                    } else {
                        $fallbackPairs[] = $line;
                    }
                }
            } else {
                $textVal = self::scalarToString($value);
                if ($textVal === '') {
                    continue;
                }
                $line = $formattedKey !== '' ? "{$formattedKey}: {$textVal}" : $textVal;
                if ($primaryMessage !== '') {
                    $details[] = $line;
                } else {
                    $fallbackPairs[] = $line;
                }
            }
        }

        if ($primaryMessage === '' && $fallbackPairs !== []) {
            $primaryMessage = array_shift($fallbackPairs);
            $details = array_merge($details, $fallbackPairs);
        }

        if ($primaryMessage === '') {
            return [];
        }

        return [self::makeEntry($type, $primaryMessage, array_values(array_unique($details)))];
    }

    /**
     * @param  list<string>  $detail
     * @return array{
     *     jenis: ?string,
     *     label: ?string,
     *     severity: 'fail'|'warning',
     *     pesan: string,
     *     detail: list<string>
     * }
     */
    private static function makeEntry(?string $type, string $pesan, array $detail = []): array
    {
        $normalizedType = $type !== null && trim($type) !== ''
            ? strtolower(trim($type))
            : self::inferTypeFromMessage($pesan);

        if ($normalizedType === null) {
            return [
                'jenis' => null,
                'label' => null,
                'severity' => 'warning',
                'pesan' => $pesan,
                'detail' => $detail,
            ];
        }

        $meta = self::TYPE_METADATA[$normalizedType] ?? [
            'label' => self::humanizeKey($normalizedType),
            'severity' => 'warning',
        ];

        return [
            'jenis' => $normalizedType,
            'label' => $meta['label'],
            'severity' => $meta['severity'],
            'pesan' => $pesan,
            'detail' => $detail,
        ];
    }

    /**
     * Pesan untuk situs aktif yang tidak diperingkat karena datanya belum lengkap.
     *
     * @return list<string>
     */
    public static function pesanTidakDiperingkat(mixed $warnings): array
    {
        $pesan = [];
        foreach (self::normalize($warnings) as $entry) {
            if ($entry['jenis'] === 'tidak_diperingkat') {
                $pesan[] = $entry['pesan'];
            }
        }

        return $pesan;
    }

    /**
     * Klasifikasikan teks peringatan polos hasil generator snapshot (PriorityService)
     * menjadi kode kategori standar agar dirender dengan badge status yang seragam.
     */
    private static function inferTypeFromMessage(string $pesan): ?string
    {
        if (preg_match('/\b(gagal\s+dimuat|tidak\s+dapat\s+dimuat)\b/iu', $pesan) === 1) {
            return 'gagal_dimuat';
        }

        if (preg_match('/\btidak\s+diperingkat\b/iu', $pesan) === 1) {
            return 'tidak_diperingkat';
        }

        if (preg_match('/\b(kurang\s+dari\s+\d+\s+percobaan|\d+\s+dari\s+3\s+percobaan|percobaan\s+kurang)\b/iu', $pesan) === 1) {
            return 'percobaan_kurang';
        }

        if (preg_match('/\b(belum\s+memiliki\s+data\s+percobaan|belum\s+memiliki\s+data\s+lighthouse|data\s+belum\s+lengkap|data\s+tidak\s+lengkap)\b/iu', $pesan) === 1) {
            return 'data_tidak_lengkap';
        }

        if (preg_match('/\b(dari\s+5\s+halaman|kurang\s+dari\s+5\s+halaman)\b/iu', $pesan) === 1) {
            return 'halaman_kurang';
        }

        if (preg_match('/\b(belum\s+memiliki\s+data\s+responden|survei\s+kosong)\b/iu', $pesan) === 1) {
            return 'survei_kosong';
        }

        if (preg_match('/(max\s*==\s*min|nilai\s+aksesibilitas\s+mentah\s+yang\s+identik)/iu', $pesan) === 1) {
            return 'ia_seragam';
        }

        return null;
    }

    /**
     * @param  array<mixed>  $data
     * @return list<string>
     */
    private static function flattenToLines(array $data): array
    {
        $lines = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $nested = self::flattenToLines($value);
                if (is_string($key) && ! is_numeric($key) && trim($key) !== '') {
                    $label = self::humanizeKey($key);
                    foreach ($nested as $line) {
                        $lines[] = "{$label}: {$line}";
                    }
                } else {
                    $lines = array_merge($lines, $nested);
                }
                continue;
            }

            $text = self::scalarToString($value);
            if ($text === '') {
                continue;
            }

            if (is_string($key) && ! is_numeric($key) && trim($key) !== '') {
                $lines[] = self::humanizeKey($key).': '.$text;
            } else {
                $lines[] = $text;
            }
        }

        return $lines;
    }

    private static function scalarToString(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_scalar($value)) {
            return trim((string) $value);
        }

        return '';
    }

    private static function humanizeKey(string $key): string
    {
        $cleaned = trim(str_replace(['_', '-'], ' ', $key));
        if ($cleaned === '') {
            return '';
        }

        return ucwords(strtolower($cleaned));
    }

    /**
     * @param  array<mixed>  $array
     * @param  list<string>  $keys
     */
    private static function hasAnyKey(array $array, array $keys): bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $array)) {
                return true;
            }
        }

        return false;
    }
}
