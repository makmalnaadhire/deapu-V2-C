<?php

namespace App\Services;

class SelectorNormalizer
{
    public const MAX_LENGTH = 255;

    /**
     * Urutan transformasi deterministik sesuai PRD Bagian 4.2:
     * 1. trim() dan ubah ke lowercase.
     * 2. Rapikan spasi berlebih (/\s+/ -> satu spasi), rapikan spasi di sekitar kombinator (>, +, ~).
     * 3. Hapus pseudo-class posisi tidak stabil: :nth-child(...), :nth-of-type(...), :first-child, :last-child.
     * 4. Batasi maksimal 255 karakter (sertakan hash deterministik bila melebihi batas indeks unik).
     */
    public function normalize(string $selector): string
    {
        // 1. trim() dan lowercase
        $normalized = mb_strtolower(trim($selector), 'UTF-8');

        if ($normalized === '') {
            return '';
        }

        // 2. Rapikan spasi berlebih dan spasi di sekitar kombinator (>, +, ~ yang bukan ~=)
        $normalized = (string) preg_replace('/\s+/u', ' ', $normalized);
        $normalized = (string) preg_replace('/\s*(>|\+|~(?!=))\s*/u', ' $1 ', $normalized);

        // 3. Hapus pseudo-class posisi yang tidak stabil
        $normalized = (string) preg_replace('/:nth-child\([^)]*\)/u', '', $normalized);
        $normalized = (string) preg_replace('/:nth-of-type\([^)]*\)/u', '', $normalized);
        $normalized = (string) preg_replace('/:first-child(?![-\w])/u', '', $normalized);
        $normalized = (string) preg_replace('/:last-child(?![-\w])/u', '', $normalized);

        // Bersihkan sisa spasi ganda atau spasi di sekitar kombinator/koma setelah penghapusan pseudo-class
        $normalized = (string) preg_replace('/\s+/u', ' ', $normalized);
        $normalized = (string) preg_replace('/\s*(>|\+|~(?!=))\s*/u', ' $1 ', $normalized);
        $normalized = (string) preg_replace('/\s*,\s*/u', ', ', $normalized);
        $normalized = trim($normalized);

        // 4. Potong maksimal 255 karakter dengan hash SHA-256 deterministik jika melebihi batas
        if (strlen($normalized) > self::MAX_LENGTH) {
            $hash = hash('sha256', $normalized);
            $prefixMaxBytes = self::MAX_LENGTH - 1 - strlen($hash); // 255 - 1 - 64 = 190
            $prefix = rtrim(mb_strcut($normalized, 0, $prefixMaxBytes, 'UTF-8'));

            return $prefix.'#'.$hash;
        }

        return $normalized;
    }
}
