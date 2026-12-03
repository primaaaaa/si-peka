<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

class PredictionService
{
    private string $fastApiUrl;

    private float $timeout;

    private string $pythonBin;

    private string $preferredFormat;

    public function __construct()
    {
        $this->fastApiUrl = rtrim((string) config('services.sipeka_ml.url', 'http://127.0.0.1:8000'), '/');
        $this->timeout = (float) config('services.sipeka_ml.timeout', 1.8);
        $this->pythonBin = (string) config('services.sipeka_ml.python_bin', 'python');
        $this->preferredFormat = (string) config('services.sipeka_ml.preferred_format', 'pkl');
    }

    /**
     * Ambil status kesehatan engine ML (FastAPI atau model lokal .pkl/.h5).
     *
     * @return array<string, mixed>
     */
    public function health(): array
    {
        return Cache::store('file')->remember('sipeka_ml_health_v1', 10, function (): array {
            $remote = $this->requestFastApi('GET', '/api/health');
            if ($remote !== null && ! empty($remote['ml_model_loaded'])) {
                $remote['bridge_mode'] = 'fastapi';

                return $remote;
            }

            $meta = $this->getModelMetadata();

            return [
                'status' => $meta['has_model'] ? 'healthy' : 'unavailable',
                'timestamp' => now()->toIso8601String(),
                'ml_model_loaded' => $meta['has_model'],
                'model_source' => $meta['has_model']
                    ? "{$meta['model']} ({$meta['versi_fitur']}) via .{$this->preferredFormat} (Laravel Bridge)"
                    : 'No model artifact found',
                'model_version' => $meta['model_version'],
                'model_type' => $meta['model'],
                'available_formats' => $meta['available_formats'],
                'total_spots_in_model' => $meta['total_spots_in_model'],
                'metrics' => [
                    'validation' => $meta['metrik_validation'],
                    'test' => $meta['metrik_test'],
                ],
                'bridge_mode' => 'local_cli',
                'version' => '2.0.0',
            ];
        });
    }

    /**
     * Ambil metadata model aktif & metrik evaluasi dari artefak lokal.
     *
     * @return array<string, mixed>
     */
    public function getModelMetadata(): array
    {
        $modelsDir = base_path('fastapi/models');
        $dataDir = base_path('fastapi/data');

        $formats = [];
        foreach (['pkl', 'h5', 'joblib'] as $fmt) {
            if (File::exists("{$modelsDir}/active_model.{$fmt}")) {
                $formats[] = $fmt;
            }
        }

        $activeJson = $this->readJsonFile("{$modelsDir}/active_model.json") ?? [];
        $summaryJson = $this->readJsonFile("{$dataDir}/active_model_summary.json") ?? [];

        return [
            'has_model' => in_array('pkl', $formats, true) || in_array('h5', $formats, true),
            'model_version' => $activeJson['versi_model'] ?? $summaryJson['model_version'] ?? 'unknown',
            'model' => $activeJson['model'] ?? $summaryJson['model'] ?? 'LinearRegression',
            'versi_fitur' => $activeJson['versi_fitur'] ?? $summaryJson['versi_fitur'] ?? 'v2',
            'available_formats' => $formats,
            'total_spots_in_model' => (int) ($summaryJson['jumlah_titik_forecast'] ?? 3072),
            'jumlah_entri_phb_v3' => (int) ($summaryJson['jumlah_entri_phb_v3'] ?? 963),
            'metrik_validation' => $activeJson['metrik_validation'] ?? $summaryJson['metrik_validation'] ?? [],
            'metrik_test' => $activeJson['metrik_test'] ?? $summaryJson['metrik_test'] ?? [],
        ];
    }

    /**
     * Ambil deret prediksi harian/mingguan/bulanan untuk wilayah tertentu.
     *
     * @return array<string, mixed>
     */
    public function getDailyPredictions(string $wilayah = 'Semua', string $timeframe = 'daily'): array
    {
        $cacheKey = 'sipeka_ml_daily_'.md5("{$wilayah}|{$timeframe}|{$this->preferredFormat}|".date('Y-m-d'));

        return Cache::store('file')->remember($cacheKey, 300, function () use ($wilayah, $timeframe): array {
            $remote = $this->requestFastApi('GET', '/api/predict/daily', [
                'wilayah' => $wilayah,
                'timeframe' => $timeframe,
                'format' => $this->preferredFormat,
            ]);
            if ($remote !== null && isset($remote['data'])) {
                $remote['bridge_mode'] = 'fastapi';

                return $remote;
            }

            $cli = $this->runCli([
                '--action', 'daily',
                '--wilayah', $wilayah,
                '--timeframe', $timeframe,
                '--format', $this->preferredFormat,
            ]);
            $cli['bridge_mode'] = 'local_cli';

            return $cli;
        });
    }

    /**
     * Ambil ringkasan prediksi per 5 wilayah DKI Jakarta.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPredictionSummary(string $timeframe = 'daily'): array
    {
        $cacheKey = 'sipeka_ml_summary_'.md5("{$timeframe}|{$this->preferredFormat}|".date('Y-m-d'));

        return Cache::store('file')->remember($cacheKey, 300, function () use ($timeframe): array {
            $remote = $this->requestFastApi('GET', '/api/predict/summary', [
                'timeframe' => $timeframe,
                'format' => $this->preferredFormat,
            ]);
            if (is_array($remote) && ! empty($remote) && isset($remote[0]['wilayah'])) {
                return $remote;
            }

            return $this->runCli([
                '--action', 'summary',
                '--timeframe', $timeframe,
                '--format', $this->preferredFormat,
            ]);
        });
    }

    /**
     * Ambil prediksi model untuk satu spot berdasarkan ID.
     *
     * @return array<string, mixed>
     */
    public function getSpotPrediction(int $spotId, ?string $tanggal = null, int $horizon = 7): array
    {
        $query = [
            'horizon' => $horizon,
            'format' => $this->preferredFormat,
        ];
        if ($tanggal !== null) {
            $query['tanggal'] = $tanggal;
        }

        $remote = $this->requestFastApi('GET', "/api/predict/spot/{$spotId}", $query);
        if ($remote !== null && isset($remote['volume_prediksi_m3'])) {
            $remote['bridge_mode'] = 'fastapi';

            return $remote;
        }

        $args = [
            '--action', 'spot',
            '--spot-id', (string) $spotId,
            '--horizon', (string) $horizon,
            '--format', $this->preferredFormat,
        ];
        if ($tanggal !== null) {
            $args[] = '--tanggal';
            $args[] = $tanggal;
        }

        $cli = $this->runCli($args);
        $cli['bridge_mode'] = 'local_cli';

        return $cli;
    }

    /**
     * Prediksi langsung berdasarkan nama titik lokasi / LPS.
     *
     * @return array<string, mixed>
     */
    public function predictByName(string $titik, ?string $tanggal = null, int $horizon = 1): array
    {
        $targetDate = $tanggal ?? now()->addDay()->toDateString();
        $remote = $this->requestFastApi('GET', '/api/predict/titik', [
            'titik' => $titik,
            'tanggal' => $targetDate,
            'horizon' => $horizon,
            'format' => $this->preferredFormat,
        ]);
        if ($remote !== null) {
            $remote['bridge_mode'] = 'fastapi';

            return $remote;
        }

        $cli = $this->runCli([
            '--action', 'predict',
            '--titik', $titik,
            '--tanggal', $targetDate,
            '--horizon', (string) $horizon,
            '--format', $this->preferredFormat,
        ]);
        $cli['bridge_mode'] = 'local_cli';

        return $cli;
    }

    /**
     * Ambil seluruh daftar titik (974 PHB v3) yang sudah diperkaya prediksi ML & di-cache.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllSpotsWithForecast(): array
    {
        return Cache::store('file')->remember('sipeka_all_spots_ml_v1', 600, function (): array {
            $spots = collect();
            try {
                if (\App\Models\Spot::count() > 0) {
                    $spots = \App\Models\Spot::query()->orderBy('id_spot')->get();
                }
            } catch (\Throwable) {
                // Database offline
            }

            if ($spots->isEmpty()) {
                $jsonPath = database_path('seeders/data/dataset_titik_phb-v3.json');
                if (File::exists($jsonPath)) {
                    $raw = json_decode(File::get($jsonPath), true);
                    if (is_array($raw)) {
                        $spots = collect($raw)->map(fn (array $item): object => (object) [
                            'id_spot' => $item['id'] ?? null,
                            'kode_kab' => $item['kode_kab'] ?? 0,
                            'wilayah_grup' => $item['wilayah_grup'] ?? 'Jakarta Pusat',
                            'lps' => $item['lps'] ?? 'Saluran Air',
                            'kab' => $item['kab'] ?? 'Jakarta',
                            'kec' => $item['kec'] ?? '',
                            'kel' => $item['kel'] ?? '',
                            'status_lahan' => $item['status_lahan'] ?? 'Pemda',
                            'luas_lahan' => $item['luas_lahan'] ?? 0,
                            'alat_berat' => $item['alat_berat'] ?? 'Tidak',
                            'truk' => $item['truk'] ?? 'Truk Konveksi',
                            'nama_koordinator' => $item['nama_koordinator'] ?? 'UPK Badan Air',
                            'lat' => $item['lat'] ?? -6.2088,
                            'lng' => $item['lng'] ?? 106.8456,
                        ]);
                    }
                }
            }

            $forecastMap = $this->getPhbV3ForecastMap();

            return $spots->map(function (object $spot) use ($forecastMap): array {
                $spotId = isset($spot->id_spot) ? (int) $spot->id_spot : null;
                $spotKey = strtoupper(trim((string) ($spot->lps ?? '')));
                $fc = ($spotId !== null && isset($forecastMap['by_id'][$spotId]))
                    ? $forecastMap['by_id'][$spotId]
                    : ($forecastMap['by_name'][$spotKey] ?? null);

                $predM3 = isset($fc['prediksi_hari_pertama_m3'])
                    ? round((float) $fc['prediksi_hari_pertama_m3'], 2)
                    : (isset($fc['rata_prediksi_harian_m3']) ? round((float) $fc['rata_prediksi_harian_m3'], 2) : 1.1);

                $status = $predM3 >= 2.2 ? 'siaga' : ($predM3 >= 1.5 ? 'waspada' : 'normal');

                return [
                    'id_spot' => $spot->id_spot,
                    'wilayah_grup' => $spot->wilayah_grup ?? 'DKI JAKARTA',
                    'lps' => $spot->lps ?? 'Saluran Air',
                    'kab' => $spot->kab ?? 'Jakarta',
                    'kec' => $spot->kec ?? '',
                    'kel' => $spot->kel ?? '',
                    'status_lahan' => $spot->status_lahan ?? 'Pemda',
                    'luas_lahan' => $spot->luas_lahan ?? 0,
                    'alat_berat' => $spot->alat_berat ?? 'Tidak',
                    'nama_koordinator' => $spot->nama_koordinator ?? 'Tim UPK BA',
                    'lat' => $spot->lat !== null ? (float) $spot->lat : -6.2088,
                    'lng' => $spot->lng !== null ? (float) $spot->lng : 106.8456,
                    'ml_prediksi_m3' => $predM3,
                    'ml_status' => $status,
                    'ml_truk' => max(1, (int) ceil($predM3 / 16)),
                    'ml_beban_persen' => min(98, max(12, (int) round(($predM3 / 4.0) * 100))),
                ];
            })->values()->all();
        });
    }

    /**
     * Ambil sebagian titik secara paginasi (lazy-loading) dengan filter wilayah & pencarian.
     *
     * @param  array{wilayah?: string|null, q?: string|null}  $filters
     * @return array{success: bool, total_all: int, total: int, offset: int, limit: int, has_more: bool, data: array<int, array<string, mixed>>}
     */
    public function getPaginatedSpotsWithForecast(array $filters = [], int $offset = 0, int $limit = 24): array
    {
        $wilayah = trim((string) ($filters['wilayah'] ?? ''));
        $q = trim((string) ($filters['q'] ?? ''));

        $cacheVersion = (int) Cache::store('file')->get('sipeka_spots_v', 1);
        $cacheKey = "sipeka_spots_p_{$cacheVersion}_" . md5("{$wilayah}|{$q}|{$offset}|{$limit}");

        return Cache::store('file')->remember($cacheKey, 300, function () use ($wilayah, $q, $offset, $limit): array {
            $totalAll = 0;
            $totalFiltered = 0;
            $spots = collect();

            try {
                $totalAll = \App\Models\Spot::count();
                if ($totalAll > 0) {
                    $query = \App\Models\Spot::query();

                    if ($wilayah !== '' && strtoupper($wilayah) !== 'SEMUA') {
                        $normWil = trim((string) preg_replace('/(KOTA\s+ADM(INISTRASI)?\.?\s*|JAKARTA\s*|DKI\s*)/i', '', $wilayah));
                        $query->where(function ($w) use ($normWil, $wilayah): void {
                            $w->where('wilayah_grup', 'LIKE', "%{$normWil}%")
                                ->orWhere('kab', 'LIKE', "%{$normWil}%")
                                ->orWhere('wilayah_grup', 'LIKE', "%{$wilayah}%");
                        });
                    }

                    if ($q !== '') {
                        $query->where(function ($sub) use ($q): void {
                            $sub->where('lps', 'LIKE', "%{$q}%")
                                ->orWhere('kel', 'LIKE', "%{$q}%")
                                ->orWhere('kec', 'LIKE', "%{$q}%")
                                ->orWhere('kab', 'LIKE', "%{$q}%");
                        });
                    }

                    $totalFiltered = (clone $query)->count();
                    $spots = $query->orderBy('id_spot')->skip($offset)->take($limit)->get();
                }
            } catch (\Throwable) {
                // DB error / fallback
            }

            // Fallback jika database belum ada data atau offline
            if ($spots->isEmpty() && $totalAll === 0) {
                $all = collect($this->getAllSpotsWithForecast());
                $totalAll = $all->count();

                $filtered = $all->filter(function (array $s) use ($wilayah, $q): bool {
                    if ($wilayah !== '' && strtoupper($wilayah) !== 'SEMUA') {
                        $normWil = trim((string) preg_replace('/(KOTA\s+ADM(INISTRASI)?\.?\s*|JAKARTA\s*|DKI\s*)/i', '', $wilayah));
                        $spotWil = $s['wilayah_grup'] ?? $s['kab'] ?? '';
                        if (stripos($spotWil, $normWil) === false && stripos($spotWil, $wilayah) === false) {
                            return false;
                        }
                    }
                    if ($q !== '') {
                        $haystack = ($s['lps'] ?? '') . ' ' . ($s['kel'] ?? '') . ' ' . ($s['kec'] ?? '') . ' ' . ($s['kab'] ?? '');
                        if (stripos($haystack, $q) === false) {
                            return false;
                        }
                    }

                    return true;
                });

                $totalFiltered = $filtered->count();
                $data = $filtered->slice($offset, $limit)->values()->all();

                return [
                    'success' => true,
                    'total_all' => $totalAll,
                    'total' => $totalFiltered,
                    'offset' => $offset,
                    'limit' => $limit,
                    'has_more' => ($offset + count($data)) < $totalFiltered,
                    'data' => $data,
                ];
            }

            $forecastMap = $this->getPhbV3ForecastMap();

            $data = $spots->map(function (object $spot) use ($forecastMap): array {
                $spotId = isset($spot->id_spot) ? (int) $spot->id_spot : null;
                $spotKey = strtoupper(trim((string) ($spot->lps ?? '')));
                $fc = ($spotId !== null && isset($forecastMap['by_id'][$spotId]))
                    ? $forecastMap['by_id'][$spotId]
                    : ($forecastMap['by_name'][$spotKey] ?? null);

                $predM3 = isset($fc['prediksi_hari_pertama_m3'])
                    ? round((float) $fc['prediksi_hari_pertama_m3'], 2)
                    : (isset($fc['rata_prediksi_harian_m3']) ? round((float) $fc['rata_prediksi_harian_m3'], 2) : 1.1);

                $status = $predM3 >= 2.2 ? 'siaga' : ($predM3 >= 1.5 ? 'waspada' : 'normal');

                return [
                    'id_spot' => $spot->id_spot,
                    'wilayah_grup' => $spot->wilayah_grup ?? 'DKI JAKARTA',
                    'lps' => $spot->lps ?? 'Saluran Air',
                    'kab' => $spot->kab ?? 'Jakarta',
                    'kec' => $spot->kec ?? '',
                    'kel' => $spot->kel ?? '',
                    'status_lahan' => $spot->status_lahan ?? 'Pemda',
                    'luas_lahan' => $spot->luas_lahan ?? 0,
                    'alat_berat' => $spot->alat_berat ?? 'Tidak',
                    'nama_koordinator' => $spot->nama_koordinator ?? 'Tim UPK BA',
                    'lat' => $spot->lat !== null ? (float) $spot->lat : -6.2088,
                    'lng' => $spot->lng !== null ? (float) $spot->lng : 106.8456,
                    'ml_prediksi_m3' => $predM3,
                    'ml_status' => $status,
                    'ml_truk' => max(1, (int) ceil($predM3 / 16)),
                    'ml_beban_persen' => min(98, max(12, (int) round(($predM3 / 4.0) * 100))),
                ];
            })->values()->all();

            return [
                'success' => true,
                'total_all' => $totalAll,
                'total' => $totalFiltered,
                'offset' => $offset,
                'limit' => $limit,
                'has_more' => ($offset + count($data)) < $totalFiltered,
                'data' => $data,
            ];
        });
    }

    /**
     * Muat peta prediksi 974 titik PHB v3 hasil export model (.h5 / .pkl).
     *
     * @return array{by_id: array<int, array<string, mixed>>, by_name: array<string, array<string, mixed>>, model_version: string|null}
     */
    public function getPhbV3ForecastMap(): array
    {
        $jsonPath = base_path('fastapi/data/titik_phb_v3_forecast.json');
        $mtime = File::exists($jsonPath) ? File::lastModified($jsonPath) : 0;

        return Cache::store('file')->remember("sipeka_phb_v3_map_{$mtime}", 600, function () use ($jsonPath): array {
            $payload = $this->readJsonFile($jsonPath);
            if (! is_array($payload) || ! isset($payload['data']) || ! is_array($payload['data'])) {
                return ['by_id' => [], 'by_name' => [], 'model_version' => null];
            }

            $byId = [];
            $byName = [];
            foreach ($payload['data'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                if (isset($item['id'])) {
                    $byId[(int) $item['id']] = $item;
                }
                if (! empty($item['titik_lokasi'])) {
                    $byName[strtoupper((string) $item['titik_lokasi'])] = $item;
                }
            }

            return [
                'by_id' => $byId,
                'by_name' => $byName,
                'model_version' => $payload['model_version'] ?? null,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>|null
     */
    private function requestFastApi(string $method, string $path, array $params = []): ?array
    {
        try {
            $client = Http::timeout($this->timeout)
                ->withOptions(['proxy' => ''])
                ->acceptJson();
            $url = "{$this->fastApiUrl}{$path}";
            $response = strtoupper($method) === 'POST'
                ? $client->post($url, $params)
                : $client->get($url, $params);

            if ($response->successful()) {
                $decoded = $response->json();

                return is_array($decoded) ? $decoded : null;
            }
        } catch (\Throwable) {
            // FastAPI belum berjalan; fallback ke CLI model lokal
        }

        return null;
    }

    /**
     * @param  array<int, string>  $args
     * @return array<string, mixed>
     */
    private function runCli(array $args): array
    {
        $script = base_path('fastapi/predict_cli.py');
        $process = new Process(array_merge([$this->pythonBin, $script], $args), base_path('fastapi'));
        $process->setTimeout(15);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException('Gagal menjalankan inferensi model ML lokal: '.$process->getErrorOutput());
        }

        $decoded = json_decode($process->getOutput(), true);
        if (! is_array($decoded)) {
            throw new \RuntimeException('Output inferensi model ML lokal tidak valid.');
        }

        return $decoded;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readJsonFile(string $path): ?array
    {
        if (! File::exists($path)) {
            return null;
        }

        $decoded = json_decode(File::get($path), true);

        return is_array($decoded) ? $decoded : null;
    }
}
