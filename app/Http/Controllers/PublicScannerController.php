<?php

namespace App\Http\Controllers;

use App\Exceptions\PageSpeedScanException;
use App\Exceptions\UnsafeUrlException;
use App\Models\PublicScan;
use App\Services\PageSpeedScannerService;
use App\Services\UrlNormalizer;
use App\Services\UrlSafetyValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicScannerController extends Controller
{
    private const SESSION_RECENT_KEY = 'public_scan_uuids';

    private const DEDUP_WINDOW_MINUTES = 10;

    public function index(Request $request): View
    {
        $sessionUuids = $request->session()->get(self::SESSION_RECENT_KEY, []);
        $recentUuids = is_array($sessionUuids)
            ? array_slice(array_values(array_filter($sessionUuids, 'is_string')), 0, 5)
            : [];

        $recentScans = $recentUuids !== []
            ? PublicScan::query()
                ->whereIn('uuid', $recentUuids)
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        return view('cek.index', [
            'recentScans' => $recentScans,
        ]);
    }

    public function scan(
        Request $request,
        UrlSafetyValidator $urlValidator,
        UrlNormalizer $urlNormalizer,
        PageSpeedScannerService $scanner
    ): JsonResponse {
        @set_time_limit(90);

        $validator = Validator::make(
            $request->all(),
            [
                'url' => ['required', 'string', 'max:2048'],
                'strategy' => ['nullable', 'string', Rule::in([
                    PublicScan::STRATEGY_MOBILE,
                    PublicScan::STRATEGY_DESKTOP,
                ])],
            ],
            [
                'url.required' => 'Alamat URL wajib diisi sebelum memulai pemindaian.',
                'url.max' => 'Alamat URL tidak boleh melebihi 2048 karakter.',
                'strategy.in' => 'Pilihan strategi perangkat harus berupa Mobile atau Desktop.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $validated = $validator->validated();
        $strategy = $validated['strategy'] ?? PublicScan::STRATEGY_MOBILE;

        try {
            $safeUrl = $urlValidator->validate((string) $validated['url']);
        } catch (UnsafeUrlException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => [
                    'url' => [$exception->getMessage()],
                ],
            ], 422);
        }

        $normalizedUrl = $urlNormalizer->normalize($safeUrl, false);

        $existingRecentScan = PublicScan::query()
            ->where('status', PublicScan::STATUS_COMPLETED)
            ->where('strategy', $strategy)
            ->where(static function ($query) use ($normalizedUrl, $safeUrl): void {
                $query->where('normalized_url', $normalizedUrl)
                    ->orWhere('url', $safeUrl)
                    ->orWhere('url', $normalizedUrl);
            })
            ->where('created_at', '>=', now()->subMinutes(self::DEDUP_WINDOW_MINUTES))
            ->latest()
            ->first();

        if ($existingRecentScan !== null) {
            $this->rememberScanInSession($request, $existingRecentScan->uuid);

            return response()->json([
                'redirect_url' => route('cek.show', ['uuid' => $existingRecentScan->uuid]),
                'uuid' => $existingRecentScan->uuid,
                'cached' => true,
            ]);
        }

        try {
            $result = $scanner->scan($safeUrl, $strategy);
        } catch (PageSpeedScanException $exception) {
            $failedScan = PublicScan::create([
                'url' => $safeUrl,
                'normalized_url' => $normalizedUrl,
                'strategy' => $strategy,
                'status' => PublicScan::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
                'user_id' => Auth::id(),
            ]);

            $this->rememberScanInSession($request, $failedScan->uuid);

            return response()->json([
                'message' => $exception->getMessage(),
                'uuid' => $failedScan->uuid,
            ], 502);
        }

        $scan = PublicScan::create([
            'url' => $safeUrl,
            'normalized_url' => $normalizedUrl,
            'strategy' => $strategy,
            'status' => PublicScan::STATUS_COMPLETED,
            'performance_score' => $result['performance_score'],
            'accessibility_score' => $result['accessibility_score'],
            'best_practices_score' => $result['best_practices_score'],
            'seo_score' => $result['seo_score'],
            'metrics_json' => $result['metrics'],
            'audits_json' => $result['audits'],
            'user_id' => Auth::id(),
        ]);

        $this->rememberScanInSession($request, $scan->uuid);

        return response()->json([
            'redirect_url' => route('cek.show', ['uuid' => $scan->uuid]),
            'uuid' => $scan->uuid,
            'cached' => false,
        ]);
    }

    public function show(string $uuid): View
    {
        $scan = PublicScan::query()
            ->where('uuid', $uuid)
            ->firstOrFail();

        return view('cek.show', [
            'scan' => $scan,
        ]);
    }

    private function rememberScanInSession(Request $request, string $uuid): void
    {
        $existing = $request->session()->get(self::SESSION_RECENT_KEY, []);
        $list = is_array($existing) ? array_filter($existing, 'is_string') : [];
        array_unshift($list, $uuid);

        $request->session()->put(
            self::SESSION_RECENT_KEY,
            array_slice(array_values(array_unique($list)), 0, 5)
        );
    }
}
