<?php

namespace App\Http\Controllers;

use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicSurveyController extends Controller
{
    public function show(string $token): View
    {
        $website = Website::query()
            ->with('institution.region')
            ->where('survey_token', $token)
            ->where('disurvei', true)
            ->firstOrFail();

        return view('survei.publik', [
            'website' => $website,
            'skalaLikert' => config('survey.skala_likert'),
            'skenarioTugas' => config('survey.skenario_tugas'),
            'butirNielsen' => config('survey.nielsen'),
            'butirSus' => config('survey.sus'),
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $website = Website::query()
            ->where('survey_token', $token)
            ->where('disurvei', true)
            ->firstOrFail();

        $eligibility = $request->validate([
            'persetujuan' => ['accepted'],
            'usia_minimal_17' => ['required', Rule::in(['ya', 'tidak'])],
            'berkepentingan' => ['required', Rule::in(['ya', 'tidak'])],
        ], [
            'persetujuan.accepted' => 'Anda wajib menyetujui lembar persetujuan sebelum melanjutkan pengisian survei.',
            'usia_minimal_17.required' => 'Silakan pilih jawaban untuk verifikasi usia minimal 17 tahun.',
            'berkepentingan.required' => 'Silakan pilih jawaban untuk verifikasi keterkaitan dengan layanan publik.',
        ]);

        if ($eligibility['usia_minimal_17'] !== 'ya' || $eligibility['berkepentingan'] !== 'ya') {
            return redirect()
                ->route('survei.publik.show', ['token' => $token])
                ->with(
                    'ineligible_message',
                    'Terima kasih atas kesediaan Anda. Survei ini khusus ditujukan bagi responden berusia minimal 17 tahun dan berkepentingan terhadap layanan publik terkait, sehingga pengisian Anda tidak disimpan.'
                );
        }

        $rules = [
            'perangkat' => ['required', Rule::in(['seluler', 'komputer'])],
            'tugas1' => ['required', Rule::in(['0', '1', 0, 1])],
            'tugas2' => ['required', Rule::in(['0', '1', 0, 1])],
            'tugas3' => ['required', Rule::in(['0', '1', 0, 1])],
            'nielsen' => ['required', 'array', 'size:18'],
            'sus' => ['required', 'array', 'size:10'],
        ];

        $attributes = [
            'perangkat' => 'Perangkat yang digunakan',
            'tugas1' => 'Skenario Tugas 1',
            'tugas2' => 'Skenario Tugas 2',
            'tugas3' => 'Skenario Tugas 3',
        ];

        for ($i = 1; $i <= 18; $i++) {
            $rules["nielsen.{$i}"] = ['required', 'integer', 'between:1,5'];
            $attributes["nielsen.{$i}"] = "Butir Nielsen nomor {$i}";
        }

        for ($i = 1; $i <= 10; $i++) {
            $rules["sus.{$i}"] = ['required', 'integer', 'between:1,5'];
            $attributes["sus.{$i}"] = "Butir SUS nomor {$i}";
        }

        $validated = $request->validate($rules, [], $attributes);

        DB::transaction(function () use ($website, $validated): void {
            // Anonim penuh: DILARANG menyimpan nama, email, atau alamat IP responden
            $response = SurveyResponse::create([
                'website_id' => $website->id,
                'sumber' => 'form',
                'perangkat' => $validated['perangkat'],
                'tugas1' => (bool) ((int) $validated['tugas1']),
                'tugas2' => (bool) ((int) $validated['tugas2']),
                'tugas3' => (bool) ((int) $validated['tugas3']),
                'is_valid' => true,
                'alasan_tidak_valid' => null,
            ]);

            $answers = [];
            for ($i = 1; $i <= 18; $i++) {
                $answers[] = [
                    'survey_response_id' => $response->id,
                    'instrumen' => 'nielsen',
                    'nomor_butir' => $i,
                    'nilai' => (int) $validated['nielsen'][$i],
                ];
            }

            for ($i = 1; $i <= 10; $i++) {
                $answers[] = [
                    'survey_response_id' => $response->id,
                    'instrumen' => 'sus',
                    'nomor_butir' => $i,
                    'nilai' => (int) $validated['sus'][$i],
                ];
            }

            SurveyAnswer::insert($answers);
        });

        return redirect()
            ->route('survei.publik.show', ['token' => $token])
            ->with(
                'survey_submitted',
                'Terima kasih! Tanggapan anonim Anda berhasil direkam untuk membantu peningkatan kualitas portal layanan publik.'
            );
    }
}
