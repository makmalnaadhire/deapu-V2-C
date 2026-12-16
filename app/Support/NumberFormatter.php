<?php

namespace App\Support;

class NumberFormatter
{
    /**
     * Bulatkan 1 angka desimal menggunakan aturan HALF_UP (hanya untuk lapisan tampilan/ekspor).
     */
    public static function round1(float $value): float
    {
        $rounded = round($value, 1, PHP_ROUND_HALF_UP);

        return $rounded == 0.0 ? 0.0 : $rounded;
    }

    /**
     * Format angka ke 1 desimal dengan pemisah koma Bahasa Indonesia (misal: 33,2).
     */
    public static function format(?float $value, string $nullPlaceholder = '-'): string
    {
        if ($value === null) {
            return $nullPlaceholder;
        }

        return number_format(self::round1($value), 1, ',', '.');
    }
}
