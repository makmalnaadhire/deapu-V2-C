<?php

namespace Tests\Unit;

use App\Services\SelectorNormalizer;
use App\Services\UrlNormalizer;
use PHPUnit\Framework\TestCase;

class NormalizerTest extends TestCase
{
    public function test_url_normalizer_menyeragamkan_host_trailing_slash_query_dan_fragment(): void
    {
        $normalizer = new UrlNormalizer();

        $this->assertSame(
            'https://penajamkab.go.id',
            $normalizer->normalize('  HTTPS://PENAJAMKAB.GO.ID:443/  ')
        );

        $this->assertSame(
            'https://penajamkab.go.id/layanan-publik',
            $normalizer->normalize('https://PenajamKab.go.id//layanan-publik/?utm_source=test#konten')
        );

        $this->assertSame(
            'https://penajamkab.go.id/layanan-publik?kategori=ktp',
            $normalizer->normalize('https://PenajamKab.go.id/layanan-publik/?kategori=ktp#bagian1', stripQuery: false)
        );

        $this->assertSame(
            'http://localhost:8080/survei',
            $normalizer->normalize('HTTP://LOCALHOST:8080/survei/')
        );
    }

    public function test_selector_normalizer_menghapus_pseudo_posisi_dan_merapikan_kombinator(): void
    {
        $normalizer = new SelectorNormalizer();

        $axeSelector = '  HTML > BODY > DIV.hero:nth-child(1) > IMG:first-child  ';
        $waveSelector = 'html>body>div.hero:nth-of-type(1)>img:last-child';

        $this->assertSame('html > body > div.hero > img', $normalizer->normalize($axeSelector));
        $this->assertSame($normalizer->normalize($axeSelector), $normalizer->normalize($waveSelector));

        // Pastikan kombinator +, ~ dirapikan tetapi operator atribut ~= tidak rusak
        $complexSelector = 'main  >  section.card:nth-child(2n + 1) + div[data-role~="utama"] ~ span:first-child';
        $this->assertSame(
            'main > section.card + div[data-role~="utama"] ~ span',
            $normalizer->normalize($complexSelector)
        );
    }

    public function test_selector_normalizer_membatasi_255_karakter_dengan_hash_deterministik(): void
    {
        $normalizer = new SelectorNormalizer();

        $prefix = str_repeat('div.wrapper > ', 22); // > 300 karakter
        $longA = $prefix.'a.tombol-satu';
        $longB = $prefix.'a.tombol-dua';

        $normA = $normalizer->normalize($longA);
        $normB = $normalizer->normalize($longB);

        $this->assertLessThanOrEqual(255, strlen($normA));
        $this->assertLessThanOrEqual(255, strlen($normB));
        $this->assertSame($normA, $normalizer->normalize($longA));
        $this->assertNotSame($normA, $normB);
    }
}
