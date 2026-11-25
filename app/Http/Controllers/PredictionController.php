<?php

namespace App\Http\Controllers;

use App\Services\PredictionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PredictionController extends Controller
{
    public function __construct(public PredictionService $predictionService)
    {
    }

    public function health(): JsonResponse
    {
        return response()->json($this->predictionService->health());
    }

    public function daily(Request $request): JsonResponse
    {
        $wilayah = (string) $request->query('wilayah', 'Semua');
        $timeframe = (string) $request->query('timeframe', 'daily');

        if (! in_array($wilayah, ['Semua', 'Pusat', 'Utara', 'Barat', 'Selatan', 'Timur'], true)) {
            return response()->json(['message' => 'Wilayah tidak valid.'], 422);
        }

        if (! in_array($timeframe, ['daily', 'weekly', 'monthly'], true)) {
            return response()->json(['message' => 'Timeframe tidak valid.'], 422);
        }

        try {
            return response()->json($this->predictionService->getDailyPredictions($wilayah, $timeframe));
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function summary(Request $request): JsonResponse
    {
        $timeframe = (string) $request->query('timeframe', 'daily');

        if (! in_array($timeframe, ['daily', 'weekly', 'monthly'], true)) {
            return response()->json(['message' => 'Timeframe tidak valid.'], 422);
        }

        try {
            return response()->json($this->predictionService->getPredictionSummary($timeframe));
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function spot(Request $request, int $spotId): JsonResponse
    {
        $tanggal = $request->query('tanggal');
        $horizon = max(1, min(30, (int) $request->query('horizon', 7)));

        try {
            return response()->json(
                $this->predictionService->getSpotPrediction($spotId, is_string($tanggal) ? $tanggal : null, $horizon)
            );
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function titik(Request $request): JsonResponse
    {
        $titik = trim((string) $request->query('titik', ''));
        if ($titik === '') {
            return response()->json(['message' => 'Parameter titik wajib diisi.'], 422);
        }

        $tanggal = $request->query('tanggal');
        $horizon = max(1, min(90, (int) $request->query('horizon', 1)));

        try {
            return response()->json(
                $this->predictionService->predictByName($titik, is_string($tanggal) ? $tanggal : null, $horizon)
            );
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function spots(Request $request): JsonResponse
    {
        $page = $request->query('page');
        $offset = $request->query('offset');
        $limit = (int) $request->query('limit', $request->query('per_page', 24));
        $wilayah = $request->query('wilayah');
        $q = $request->query('q');
        $all = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);

        // Jika dipanggil tanpa parameter pagination/filter atau eksplisit all=true, kembalikan semua titik (backward-compat)
        if ($all || ($page === null && $offset === null && ! $request->has('wilayah') && ! $request->has('q'))) {
            $spots = $this->predictionService->getAllSpotsWithForecast();

            return response()
                ->json(['total' => count($spots), 'data' => $spots])
                ->header('Cache-Control', 'public, max-age=300');
        }

        $limit = max(1, min(100, $limit));
        if ($offset !== null) {
            $calculatedOffset = max(0, (int) $offset);
        } elseif ($page !== null) {
            $calculatedOffset = max(0, ((int) $page - 1) * $limit);
        } else {
            $calculatedOffset = 0;
        }

        $result = $this->predictionService->getPaginatedSpotsWithForecast([
            'wilayah' => is_string($wilayah) ? $wilayah : null,
            'q' => is_string($q) ? $q : null,
        ], $calculatedOffset, $limit);

        return response()
            ->json($result)
            ->header('Cache-Control', 'public, max-age=60');
    }
}
