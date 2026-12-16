<?php

namespace App\Services;

class UrlNormalizer
{
    /**
     * Normalisasi URL halaman untuk pencocokan impor:
     * - Lowercase scheme dan host
     * - Hapus port bawaan (:80 untuk http, :443 untuk https)
     * - Rapikan garis miring ganda dan hapus trailing slash
     * - Hapus query string (opsional, default true) dan fragment (#...)
     */
    public function normalize(string $url, bool $stripQuery = true): string
    {
        $trimmed = trim($url);

        if ($trimmed === '') {
            return '';
        }

        if (! preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $trimmed)) {
            $trimmed = 'https://'.ltrim($trimmed, '/');
        }

        $parts = parse_url($trimmed);

        if ($parts === false || empty($parts['host'])) {
            return '';
        }

        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host = strtolower($parts['host']);

        $portSegment = '';
        if (isset($parts['port'])) {
            $port = (int) $parts['port'];
            $isDefaultPort = ($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443);
            if (! $isDefaultPort) {
                $portSegment = ':'.$port;
            }
        }

        $path = $parts['path'] ?? '';
        if ($path !== '') {
            $path = (string) preg_replace('#/{2,}#', '/', $path);
            $path = rtrim($path, '/');
            if ($path !== '' && ! str_starts_with($path, '/')) {
                $path = '/'.$path;
            }
        }

        $querySegment = '';
        if (! $stripQuery && isset($parts['query']) && $parts['query'] !== '') {
            $querySegment = '?'.$parts['query'];
        }

        return "{$scheme}://{$host}{$portSegment}{$path}{$querySegment}";
    }
}
