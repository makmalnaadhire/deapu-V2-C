<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\Page;
use App\Models\Region;
use App\Models\Website;
use Illuminate\Database\Seeder;

class DummyPortalSeeder extends Seeder
{
    public function run(): void
    {
        $regions = Region::all()->keyBy('kode');

        $sites = [
            // 4 Portal Utama (disurvei = true)
            [
                'region_kode' => 'PPU',
                'institution_nama' => 'Pemerintah Kabupaten Penajam Paser Utara',
                'institution_jenis' => 'pemda',
                'url' => 'https://penajamkab.go.id',
                'jenis' => 'portal_utama',
                'disurvei' => true,
                'survey_token' => 'ppuportalutama2026deapusurvey001',
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'KUKAR',
                'institution_nama' => 'Pemerintah Kabupaten Kutai Kartanegara',
                'institution_jenis' => 'pemda',
                'url' => 'https://kukarkab.go.id',
                'jenis' => 'portal_utama',
                'disurvei' => true,
                'survey_token' => 'kukarportalutama2026deapusurv002',
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'BPN',
                'institution_nama' => 'Pemerintah Kota Balikpapan',
                'institution_jenis' => 'pemda',
                'url' => 'https://web.balikpapan.go.id',
                'jenis' => 'portal_utama',
                'disurvei' => true,
                'survey_token' => 'bpnportalutama2026deapusurvey003',
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'SMD',
                'institution_nama' => 'Pemerintah Kota Samarinda',
                'institution_jenis' => 'pemda',
                'url' => 'https://samarindakota.go.id',
                'jenis' => 'portal_utama',
                'disurvei' => true,
                'survey_token' => 'smdportalutama2026deapusurvey004',
                'status' => 'aktif',
                'alasan_status' => null,
            ],

            // 8 Situs Perangkat Daerah aktif (disurvei = false)
            [
                'region_kode' => 'PPU',
                'institution_nama' => 'Dinas Kependudukan dan Pencatatan Sipil Kab. PPU',
                'institution_jenis' => 'perangkat_daerah',
                'url' => 'https://disdukcapil.penajamkab.go.id',
                'jenis' => 'perangkat_daerah',
                'disurvei' => false,
                'survey_token' => null,
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'PPU',
                'institution_nama' => 'Dinas Kesehatan Kab. PPU',
                'institution_jenis' => 'perangkat_daerah',
                'url' => 'https://dinkes.penajamkab.go.id',
                'jenis' => 'perangkat_daerah',
                'disurvei' => false,
                'survey_token' => null,
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'KUKAR',
                'institution_nama' => 'Dinas Kependudukan dan Pencatatan Sipil Kab. Kutai Kartanegara',
                'institution_jenis' => 'perangkat_daerah',
                'url' => 'https://disdukcapil.kukarkab.go.id',
                'jenis' => 'perangkat_daerah',
                'disurvei' => false,
                'survey_token' => null,
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'KUKAR',
                'institution_nama' => 'Dinas Penanaman Modal dan PTSP Kab. Kutai Kartanegara',
                'institution_jenis' => 'perangkat_daerah',
                'url' => 'https://dpmptsp.kukarkab.go.id',
                'jenis' => 'perangkat_daerah',
                'disurvei' => false,
                'survey_token' => null,
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'BPN',
                'institution_nama' => 'Dinas Kependudukan dan Pencatatan Sipil Kota Balikpapan',
                'institution_jenis' => 'perangkat_daerah',
                'url' => 'https://capil.balikpapan.go.id',
                'jenis' => 'perangkat_daerah',
                'disurvei' => false,
                'survey_token' => null,
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'BPN',
                'institution_nama' => 'Dinas Kesehatan Kota Balikpapan',
                'institution_jenis' => 'perangkat_daerah',
                'url' => 'https://dkk.balikpapan.go.id',
                'jenis' => 'perangkat_daerah',
                'disurvei' => false,
                'survey_token' => null,
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'SMD',
                'institution_nama' => 'Dinas Kependudukan dan Pencatatan Sipil Kota Samarinda',
                'institution_jenis' => 'perangkat_daerah',
                'url' => 'https://disdukcapil.samarindakota.go.id',
                'jenis' => 'perangkat_daerah',
                'disurvei' => false,
                'survey_token' => null,
                'status' => 'aktif',
                'alasan_status' => null,
            ],
            [
                'region_kode' => 'SMD',
                'institution_nama' => 'Dinas Pendidikan dan Kebudayaan Kota Samarinda',
                'institution_jenis' => 'perangkat_daerah',
                'url' => 'https://disdikbud.samarindakota.go.id',
                'jenis' => 'perangkat_daerah',
                'disurvei' => false,
                'survey_token' => null,
                'status' => 'aktif',
                'alasan_status' => null,
            ],

            // 1 Situs gagal_dimuat
            [
                'region_kode' => 'KUKAR',
                'institution_nama' => 'Dinas Perhubungan Kab. Kutai Kartanegara',
                'institution_jenis' => 'perangkat_daerah',
                'url' => 'https://dishub.kukarkab.go.id',
                'jenis' => 'perangkat_daerah',
                'disurvei' => false,
                'survey_token' => null,
                'status' => 'gagal_dimuat',
                'alasan_status' => 'Server mengembalikan galat HTTP 503 Service Unavailable dan waktu tunggu koneksi habis saat pengujian.',
            ],
        ];

        $pageSlugs = [
            1 => ['tipe' => 'beranda', 'path' => ''],
            2 => ['tipe' => 'layanan', 'path' => '/layanan-publik'],
            3 => ['tipe' => 'layanan', 'path' => '/informasi-ppid'],
            4 => ['tipe' => 'layanan', 'path' => '/pengaduan-masyarakat'],
            5 => ['tipe' => 'layanan', 'path' => '/profil-instansi'],
        ];

        foreach ($sites as $site) {
            $region = $regions[$site['region_kode']];

            $institution = Institution::updateOrCreate(
                [
                    'region_id' => $region->id,
                    'nama' => $site['institution_nama'],
                ],
                [
                    'jenis' => $site['institution_jenis'],
                ]
            );

            $website = Website::updateOrCreate(
                ['url' => $site['url']],
                [
                    'institution_id' => $institution->id,
                    'jenis' => $site['jenis'],
                    'disurvei' => $site['disurvei'],
                    'survey_token' => $site['survey_token'],
                    'status' => $site['status'],
                    'alasan_status' => $site['alasan_status'],
                    'tanggal_cek' => '2026-12-01',
                ]
            );

            $baseUrl = rtrim($site['url'], '/');

            foreach ($pageSlugs as $urutan => $pageMeta) {
                $fullUrl = $baseUrl.$pageMeta['path'];
                $normalizedUrl = $this->normalizeUrl($fullUrl);

                Page::updateOrCreate(
                    [
                        'website_id' => $website->id,
                        'urutan' => $urutan,
                    ],
                    [
                        'url' => $fullUrl,
                        'url_norm' => $normalizedUrl,
                        'tipe' => $pageMeta['tipe'],
                    ]
                );
            }
        }
    }

    private function normalizeUrl(string $url): string
    {
        $parts = parse_url(trim($url));
        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host = strtolower($parts['host'] ?? '');
        $path = isset($parts['path']) ? rtrim($parts['path'], '/') : '';

        return "{$scheme}://{$host}{$path}";
    }
}
