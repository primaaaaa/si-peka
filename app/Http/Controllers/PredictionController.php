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

    public function spots(): JsonResponse
    {
        $spots = $this->predictionService->getAllSpotsWithForecast();

        return response()
            ->json(['total' => count($spots), 'data' => $spots])
            ->header('Cache-Control', 'public, max-age=300');
    }
}
