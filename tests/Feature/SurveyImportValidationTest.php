<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Region;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SurveyImportValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $peneliti;

    private Website $portalUtama;

    protected function setUp(): void
    {
        parent::setUp();

        $this->peneliti = User::factory()->peneliti()->create();
        $region = Region::create(['kode' => 'PPU', 'nama' => 'Kabupaten Penajam Paser Utara']);
        $institution = Institution::create([
            'region_id' => $region->id,
            'nama' => 'Pemerintah Kabupaten Penajam Paser Utara',
            'jenis' => 'pemda',
        ]);
        $this->portalUtama = Website::create([
            'institution_id' => $institution->id,
            'url' => 'https://penajamkab.go.id',
            'jenis' => 'portal_utama',
            'disurvei' => true,
            'survey_token' => 'ppuportalutama2026deapusurvey001',
            'status' => 'aktif',
        ]);
    }

    /**
     * Skenario 9 (Black-Box Feature):
     * CSV survei dengan baris kosong / di luar rentang 1..5 -> baris tidak lengkap ditolak dari kalkulasi,
     * peringatan tampil, dan jumlah responden valid tercatat akurat.
     */
    public function test_skenario_9_impor_csv_survei_tidak_lengkap_ditolak_per_baris_dan_valid_tercatat_akurat(): void
    {
        $fixtureContent = (string) file_get_contents(base_path('tests/fixtures/survey_incomplete.csv'));
        $upload = UploadedFile::fake()->createWithContent('survey_incomplete.csv', $fixtureContent);

        $this->actingAs($this->peneliti)
            ->post(route('impor.preview', ['jenis' => 'survei']), [
                'berkas_csv' => $upload,
            ])
            ->assertRedirect(route('impor.show', ['jenis' => 'survei']));

        $previewToken = session('import_preview.survei.token');
        $this->assertNotEmpty($previewToken);

        $this->actingAs($this->peneliti)
            ->get(route('impor.show', ['jenis' => 'survei']))
            ->assertOk()
            ->assertSee('Peringatan Validasi:')
            ->assertSee('n7, sus4')
            ->assertSee('sus10');

        $this->actingAs($this->peneliti)
            ->post(route('impor.commit', ['jenis' => 'survei']), [
                'preview_token' => $previewToken,
            ])
            ->assertRedirect(route('impor.show', ['jenis' => 'survei']))
            ->assertSessionHas('status')
            ->assertSessionHas('import_warnings');

        $this->assertSame(2, SurveyResponse::where('is_valid', true)->count());
        $this->assertSame(2, SurveyResponse::where('is_valid', false)->count());
        $this->assertSame(56, SurveyAnswer::count()); // 2 responden valid x 28 butir
    }

    public function test_survei_publik_dapat_diakses_tanpa_login_dan_memenuhi_struktur_aksesibilitas_wcag(): void
    {
        $response = $this->get(route('survei.publik.show', ['token' => $this->portalUtama->survey_token]));

        $response->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('Langsung ke formulir survei')
            ->assertSee('Lembar Persetujuan (Informed Consent)')
            ->assertSee('Verifikasi Kriteria Responden')
            ->assertSee('Penilaian Heuristik Nielsen (18 Butir)')
            ->assertSee('System Usability Scale / SUS (10 Butir)')
            ->assertSee('<fieldset', false)
            ->assertSee('<legend', false)
            ->assertSee('aria-label="Nielsen 1:', false)
            ->assertSee('aria-label="SUS 1:', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('name="nama"', false);
    }

    public function test_survei_publik_menolak_responden_tidak_memenuhi_kriteria_tanpa_menyimpan_data(): void
    {
        $response = $this->post(route('survei.publik.store', ['token' => $this->portalUtama->survey_token]), [
            'persetujuan' => '1',
            'usia_minimal_17' => 'tidak',
            'berkepentingan' => 'ya',
        ]);

        $response->assertRedirect(route('survei.publik.show', ['token' => $this->portalUtama->survey_token]));
        $response->assertSessionHas('ineligible_message');
        $this->assertSame(0, SurveyResponse::count());
        $this->assertSame(0, SurveyAnswer::count());
    }

    public function test_survei_publik_menyimpan_jawaban_valid_secara_anonim_tanpa_kolom_pii(): void
    {
        // Pastikan skema survey_responses tidak memiliki kolom nama, email, maupun IP
        $columns = Schema::getColumnListing('survey_responses');
        $this->assertNotContains('name', $columns);
        $this->assertNotContains('nama', $columns);
        $this->assertNotContains('email', $columns);
        $this->assertNotContains('ip_address', $columns);
        $this->assertNotContains('ip', $columns);

        $nielsen = [];
        for ($i = 1; $i <= 18; $i++) {
            $nielsen[$i] = 4;
        }
        $sus = [];
        for ($i = 1; $i <= 10; $i++) {
            $sus[$i] = $i % 2 === 1 ? 5 : 1;
        }

        $response = $this->post(route('survei.publik.store', ['token' => $this->portalUtama->survey_token]), [
            'persetujuan' => '1',
            'usia_minimal_17' => 'ya',
            'berkepentingan' => 'ya',
            'perangkat' => 'seluler',
            'tugas1' => '1',
            'tugas2' => '1',
            'tugas3' => '0',
            'nielsen' => $nielsen,
            'sus' => $sus,
        ]);

        $response->assertRedirect(route('survei.publik.show', ['token' => $this->portalUtama->survey_token]));
        $response->assertSessionHas('survey_submitted');

        $saved = SurveyResponse::firstOrFail();
        $this->assertSame('form', $saved->sumber);
        $this->assertSame('seluler', $saved->perangkat);
        $this->assertTrue($saved->is_valid);
        $this->assertTrue($saved->tugas1);
        $this->assertTrue($saved->tugas2);
        $this->assertFalse($saved->tugas3);
        $this->assertSame(18, $saved->answers()->where('instrumen', 'nielsen')->count());
        $this->assertSame(10, $saved->answers()->where('instrumen', 'sus')->count());
    }

    public function test_token_survei_tidak_valid_mengembalikan_404(): void
    {
        $this->get('/survei/token-tidak-terdaftar-999999')->assertNotFound();
    }
}
