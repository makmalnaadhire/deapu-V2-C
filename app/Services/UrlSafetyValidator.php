<?php

namespace App\Services;

use App\Exceptions\UnsafeUrlException;
use Closure;

class UrlSafetyValidator
{
    private const ALLOWED_PORTS = [80, 443];

    private Closure $dnsResolver;

    public function __construct(?Closure $dnsResolver = null)
    {
        $this->dnsResolver = $dnsResolver ?? static fn (string $host): array|false => @dns_get_record($host, DNS_A | DNS_AAAA);
    }

    public function validate(string $url): string
    {
        $trimmed = trim($url);

        if ($trimmed === '' || strlen($trimmed) > 2048) {
            throw new UnsafeUrlException('Alamat URL wajib diisi dan tidak boleh melebihi 2048 karakter.');
        }

        // Cegah penyelundupan userinfo kosong seperti http://@host sebelum parse_url.
        if (preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://([^/?\#]*)#', $trimmed, $authorityMatch) === 1
            && str_contains($authorityMatch[1], '@')) {
            throw new UnsafeUrlException('Alamat URL tidak boleh memuat informasi kredensial pengguna.');
        }

        $parts = parse_url($trimmed);

        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new UnsafeUrlException('Format URL tidak valid. Pastikan alamat diawali http:// atau https://.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new UnsafeUrlException('Skema URL tidak diizinkan. Hanya alamat http:// dan https:// yang dapat dipindai.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeUrlException('Alamat URL tidak boleh memuat informasi kredensial pengguna.');
        }

        if (isset($parts['port']) && ! in_array((int) $parts['port'], self::ALLOWED_PORTS, true)) {
            throw new UnsafeUrlException('Nomor port pada URL tidak diizinkan. Hanya port standar 80 dan 443 yang didukung.');
        }

        $rawHost = strtolower(trim((string) $parts['host']));
        if (str_contains($rawHost, '%')) {
            throw new UnsafeUrlException('Nama host atau alamat IPv6 dengan pengenal zona lokal tidak diizinkan.');
        }

        $isBracketedIpv6 = str_starts_with($rawHost, '[') && str_ends_with($rawHost, ']');
        $unbracketedHost = $isBracketedIpv6 ? substr($rawHost, 1, -1) : $rawHost;
        $normalizedHost = rtrim($unbracketedHost, '.');

        if ($normalizedHost === '' || (! $isBracketedIpv6 && (str_contains($rawHost, '[') || str_contains($rawHost, ']')))) {
            throw new UnsafeUrlException('Nama host pada URL tidak valid.');
        }

        if ($this->isBlockedHostname($normalizedHost)) {
            throw new UnsafeUrlException('Pemindaian ke host lokal atau domain internal (.local, .test, localhost) tidak diizinkan.');
        }

        if (filter_var($normalizedHost, FILTER_VALIDATE_IP) !== false) {
            $this->assertPublicIp($normalizedHost);
            $this->assertSyntacticallyValidUrl($trimmed, $rawHost, $isBracketedIpv6 ? '['.$normalizedHost.']' : $normalizedHost);

            return $trimmed;
        }

        if ($isBracketedIpv6) {
            throw new UnsafeUrlException('Format alamat IPv6 pada URL tidak valid.');
        }

        // Tolak representasi IPv4 numerik non-standar (desimal tunggal, heksadesimal, atau oktal).
        if (preg_match('/^(?:0x[0-9a-f]+|\d+|\d+(?:\.\d+){1,3})$/i', $normalizedHost) === 1) {
            throw new UnsafeUrlException('Representasi alamat IP tidak standar tidak diizinkan.');
        }

        $asciiHost = $this->toAsciiHost($normalizedHost);
        $this->assertSyntacticallyValidUrl($trimmed, $rawHost, $asciiHost);

        $dnsResult = ($this->dnsResolver)($asciiHost);
        $resolvedIps = $this->extractIpsFromDnsResult($dnsResult);

        if ($resolvedIps === []) {
            throw new UnsafeUrlException('Nama domain pada URL tidak dapat ditemukan melalui resolusi DNS.');
        }

        foreach ($resolvedIps as $ip) {
            $this->assertPublicIp($ip);
        }

        return $trimmed;
    }

    /**
     * Mendukung keluaran standar dns_get_record (record A & AAAA) maupun daftar string IP pada pengujian.
     *
     * @return array<int, string>
     */
    private function extractIpsFromDnsResult(mixed $dnsResult): array
    {
        if (! is_array($dnsResult) || $dnsResult === []) {
            return [];
        }

        $ips = [];

        foreach ($dnsResult as $entry) {
            if (is_string($entry) && trim($entry) !== '') {
                $ips[] = trim($entry);

                continue;
            }

            if (! is_array($entry)) {
                continue;
            }

            if (isset($entry['ip']) && is_string($entry['ip']) && trim($entry['ip']) !== '') {
                $ips[] = trim($entry['ip']);
            }

            if (isset($entry['ipv6']) && is_string($entry['ipv6']) && trim($entry['ipv6']) !== '') {
                $ips[] = trim($entry['ipv6']);
            }
        }

        return array_values(array_unique($ips));
    }

    private function isBlockedHostname(string $host): bool
    {
        if ($host === 'localhost') {
            return true;
        }

        foreach (['.localhost', '.local', '.test'] as $blockedSuffix) {
            if (str_ends_with($host, $blockedSuffix)) {
                return true;
            }
        }

        return false;
    }

    private function assertPublicIp(string $ip): void
    {
        $validPublic = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($validPublic === false) {
            throw new UnsafeUrlException('Pemindaian ke alamat IP privat atau jaringan internal tidak diizinkan.');
        }

        // PHP filter_var tidak menolak IPv4-mapped/compatible IPv6 seperti ::ffff:127.0.0.1; periksa 4 byte IPv4 tersemat.
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $packed = @inet_pton($ip);
            if ($packed === false || strlen($packed) !== 16) {
                throw new UnsafeUrlException('Alamat IPv6 pada URL tidak valid.');
            }

            $prefix12 = substr($packed, 0, 12);
            $isIpv4Mapped = $prefix12 === str_repeat("\x00", 10)."\xff\xff";
            $isIpv4Compatible = $prefix12 === str_repeat("\x00", 12);
            $isNat64WellKnown = $prefix12 === "\x00\x64\xff\x9b".str_repeat("\x00", 8);

            if ($isIpv4Mapped || $isIpv4Compatible || $isNat64WellKnown) {
                $embeddedIpv4 = @inet_ntop(substr($packed, 12, 4));
                if (
                    ! is_string($embeddedIpv4)
                    || filter_var($embeddedIpv4, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
                ) {
                    throw new UnsafeUrlException('Pemindaian ke alamat IPv6 lokal atau terpetakan ke jaringan privat tidak diizinkan.');
                }
            }
        }
    }

    private function toAsciiHost(string $host): string
    {
        if (preg_match('/[^\x20-\x7e]/', $host) === 1 && function_exists('idn_to_ascii')) {
            $converted = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($converted === false || $converted === '') {
                throw new UnsafeUrlException('Nama domain internasional pada URL tidak valid.');
            }

            return strtolower($converted);
        }

        return $host;
    }

    private function assertSyntacticallyValidUrl(string $originalUrl, string $rawHost, string $asciiHost): void
    {
        $candidate = $rawHost !== $asciiHost && ! str_starts_with($rawHost, '[')
            ? (string) preg_replace('/'.preg_quote($rawHost, '/').'/i', $asciiHost, $originalUrl, 1)
            : $originalUrl;

        if (filter_var($candidate, FILTER_VALIDATE_URL) === false) {
            throw new UnsafeUrlException('Format alamat URL tidak valid.');
        }
    }
}
