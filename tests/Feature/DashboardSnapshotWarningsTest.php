<?php

namespace Tests\Feature;

use App\Models\IndexSnapshot;
use App\Models\User;
use App\Support\SnapshotWarningFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSnapshotWarningsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_dan_snapshot_merender_catatan_peringatan_berbentuk_array_bersarang_dan_string(): void
    {
        $peneliti = User::factory()->peneliti()->create();
        $pengelola = User::factory()->pengelola()->create();

        $snapshot = IndexSnapshot::create([
            'nama' => 'Snapshot Uji Peringatan Campuran',
            'w_a' => 1.0 / 3.0,
            'w_p' => 1.0 / 3.0,
            'w_u' => 1.0 / 3.0,
            'catatan_peringatan' => [
                [
                    'jenis' => 'gagal_dimuat',
                    'pesan' => 'Dinas Perhubungan (https://dishub.example/): Situs tidak dapat dimuat saat pengujian.',
                    'website_id' => 16,
                ],
                [
                    'jenis' => 'tidak_diperingkat',
                    'pesan' => 'Dinas Kesehatan (https://dinkes.example/): Data belum lengkap (IP); situs tidak diperingkat.',
                    'website_id' => 2,
                ],
                [
                    'jenis' => 'percobaan_kurang',
                    'pesan' => 'Disdukcapil (https://disdukcapil.example/): halaman 3 komputer 2 dari 3 percobaan.',
                    'website_id' => 7,
                    'rincian' => [
                        'perangkat' => 'komputer',
                        'percobaan_tersedia' => [1, 2],
                    ],
                ],
                'Situs aktif https://portal.example/ baru memiliki 3 dari 5 halaman standar evaluasi.',
                [
                    'Catatan bersarang dalam list tanpa kunci pesan.',
                ],
            ],
            'dibuat_oleh' => $peneliti->id,
        ]);

        // /dashboard harus mengembalikan 200 untuk peneliti maupun pengelola
        foreach ([$peneliti, $pengelola] as $actor) {
            $this->actingAs($actor)
                ->get(route('dashboard', ['snapshot_id' => $snapshot->id]))
                ->assertOk()
                ->assertSee('Catatan Snapshot')
                ->assertSee('Gagal Dimuat')
                ->assertSee('Tidak Diperingkat')
                ->assertSee('Percobaan Kurang')
                ->assertSee('Dinas Perhubungan (https://dishub.example/): Situs tidak dapat dimuat saat pengujian.')
                ->assertSee('Dinas Kesehatan (https://dinkes.example/): Data belum lengkap (IP); situs tidak diperingkat.')
                ->assertSee('Disdukcapil (https://disdukcapil.example/): halaman 3 komputer 2 dari 3 percobaan.')
                ->assertSee('Perangkat: komputer')
                ->assertSee('Situs aktif https://portal.example/ baru memiliki 3 dari 5 halaman standar evaluasi.')
                ->assertSee('Catatan bersarang dalam list tanpa kunci pesan.')
                ->assertDontSee('website_id');
        }

        // /snapshot juga menampilkan catatan_peringatan snapshot terakhir tanpa error
        $this->actingAs($peneliti)
            ->get(route('snapshot.index'))
            ->assertOk()
            ->assertSee('Gagal Dimuat')
            ->assertSee('Tidak Diperingkat')
            ->assertSee('Percobaan Kurang')
            ->assertSee('Situs aktif https://portal.example/ baru memiliki 3 dari 5 halaman standar evaluasi.');
    }

    public function test_dashboard_tetap_status_200_untuk_catatan_peringatan_array_asosiatif_berkelompok(): void
    {
        $peneliti = User::factory()->peneliti()->create();

        $snapshot = IndexSnapshot::create([
            'nama' => 'Snapshot Uji Peringatan Berkelompok',
            'w_a' => 1.0 / 3.0,
            'w_p' => 1.0 / 3.0,
            'w_u' => 1.0 / 3.0,
            'catatan_peringatan' => [
                'halaman_kurang' => [
                    'Portal A baru memiliki 2 dari 5 halaman.',
                    'Portal B baru memiliki 4 dari 5 halaman.',
                ],
                'audit_aksesibilitas' => [
                    'pesan' => ['Catatan 1', 'Catatan 2'],
                ],
            ],
            'dibuat_oleh' => $peneliti->id,
        ]);

        $this->actingAs($peneliti)
            ->get(route('dashboard', ['snapshot_id' => $snapshot->id]))
            ->assertOk()
            ->assertSee('Halaman Kurang')
            ->assertSee('Portal A baru memiliki 2 dari 5 halaman.')
            ->assertSee('Portal B baru memiliki 4 dari 5 halaman.')
            ->assertSee('Audit Aksesibilitas')
            ->assertSee('Catatan 1')
            ->assertSee('Catatan 2');
    }

    public function test_peringatan_teks_polos_generator_snapshot_diklasifikasikan_dan_dikelompokkan_dengan_badge(): void
    {
        $peneliti = User::factory()->peneliti()->create();

        $rawWarnings = [
            'Halaman https://balikpapan.go.id/ belum memiliki data percobaan Lighthouse seluler.',
            'Halaman https://balikpapan.go.id/layanan-1 belum memiliki data percobaan Lighthouse seluler.',
            'Halaman https://balikpapan.go.id/layanan-2 belum memiliki data percobaan Lighthouse komputer.',
            'Halaman https://balikpapan.go.id/layanan-3 belum memiliki data percobaan Lighthouse komputer.',
            'Halaman https://samarindakota.go.id/ memiliki kurang dari 3 percobaan Lighthouse komputer (2 percobaan).',
            'Halaman https://samarindakota.go.id/layanan memiliki kurang dari 3 percobaan Lighthouse seluler (1 percobaan).',
            'Situs https://dishub.kukarkab.go.id/ gagal dimuat saat pengujian.',
        ];

        $normalized = SnapshotWarningFormatter::normalize($rawWarnings);
        $this->assertSame('data_tidak_lengkap', $normalized[0]['jenis']);
        $this->assertSame('Data Tidak Lengkap', $normalized[0]['label']);
        $this->assertSame('percobaan_kurang', $normalized[4]['jenis']);
        $this->assertSame('Percobaan Kurang', $normalized[4]['label']);
        $this->assertSame('gagal_dimuat', $normalized[6]['jenis']);
        $this->assertSame('Gagal Dimuat', $normalized[6]['label']);
        $this->assertSame('fail', $normalized[6]['severity']);

        $groups = SnapshotWarningFormatter::group($rawWarnings);
        $this->assertSame('gagal_dimuat', $groups[0]['key']);
        $this->assertSame('data_tidak_lengkap', $groups[1]['key']);
        $this->assertCount(4, $groups[1]['items']);
        $this->assertSame('percobaan_kurang', $groups[2]['key']);
        $this->assertCount(2, $groups[2]['items']);

        $snapshot = IndexSnapshot::create([
            'nama' => 'Snapshot Generator Asli',
            'w_a' => 1.0 / 3.0,
            'w_p' => 1.0 / 3.0,
            'w_u' => 1.0 / 3.0,
            'catatan_peringatan' => $rawWarnings,
            'dibuat_oleh' => $peneliti->id,
        ]);

        $this->actingAs($peneliti)
            ->get(route('snapshot.index'))
            ->assertOk()
            ->assertSee('Gagal Dimuat')
            ->assertSee('Data Tidak Lengkap')
            ->assertSee('Percobaan Kurang')
            ->assertSee('Tampilkan semua (4)')
            ->assertSee('Halaman https://balikpapan.go.id/ belum memiliki data percobaan Lighthouse seluler.')
            ->assertSee('Halaman https://samarindakota.go.id/ memiliki kurang dari 3 percobaan Lighthouse komputer (2 percobaan).')
            ->assertSee('Konfirmasi Hapus Snapshot')
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertDontSee('confirm(');

        $this->actingAs($peneliti)
            ->get(route('dashboard', ['snapshot_id' => $snapshot->id]))
            ->assertOk()
            ->assertSee('Gagal Dimuat')
            ->assertSee('Data Tidak Lengkap')
            ->assertSee('Percobaan Kurang')
            ->assertSee('Tampilkan semua (4)');
    }
}
