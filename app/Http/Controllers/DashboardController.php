<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Petugas;
use App\Models\Spot;
use App\Services\PredictionService;
use Illuminate\Support\Facades\File;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman utama dashboard SiPeka.
     */
    public function index(PredictionService $predictionService)
    {
        $totalSpots = 0;
        $sampleSpots = collect();

        // 1. Ambil titik pantau awal dari Database Eloquent (sisanya dimuat asinkron via /ml/spots)
        try {
            $totalSpots = Spot::count();
            if ($totalSpots > 0) {
                $sampleSpots = Spot::query()
                    ->orderBy('id_spot')
                    ->limit(12)
                    ->get();
            }
        } catch (\Throwable $e) {
            // Database offline / belum dimigrasi
        }

        // 2. Jika database kosong atau koneksi belum aktif, gunakan fallback dari dataset JSON asli
        if ($sampleSpots->isEmpty()) {
            $jsonPath = database_path('seeders/data/dataset_titik_phb-v3.json');
            if (File::exists($jsonPath)) {
                $raw = json_decode(File::get($jsonPath), true);
                if (is_array($raw)) {
                    $totalSpots = count($raw);
                    $sampleSpots = collect(array_slice($raw, 0, 12))->map(function ($item) {
                        return (object) [
                            'id_spot'          => $item['id'] ?? null,
                            'kode_kab'         => $item['kode_kab'] ?? 0,
                            'wilayah_grup'     => $item['wilayah_grup'] ?? 'Jakarta Pusat',
                            'lps'              => $item['lps'] ?? 'Saluran Air',
                            'kab'              => $item['kab'] ?? 'Jakarta',
                            'kec'              => $item['kec'] ?? '',
                            'kel'              => $item['kel'] ?? '',
                            'status_lahan'     => $item['status_lahan'] ?? 'Pemda',
                            'luas_lahan'       => $item['luas_lahan'] ?? 0,
                            'alat_berat'       => $item['alat_berat'] ?? 'Tidak',
                            'truk'             => $item['truk'] ?? 'Truk Konveksi',
                            'nama_koordinator' => $item['nama_koordinator'] ?? 'UPK Badan Air',
                            'lat'              => $item['lat'] ?? -6.2088,
                            'lng'              => $item['lng'] ?? 106.8456,
                            'kat'              => $item['kat'] ?? 'Saluran PHB',
                        ];
                    });
                }
            }
        }

        // 3. Ambil data laporan lapangan langsung dari Eloquent Database (FR03, FR04, FR15, FR16)
        try {
            $sampleReports = Laporan::query()->latest('id')->get();
        } catch (\Throwable) {
            $sampleReports = collect();
        }

        // 4. Ambil master data petugas UPK Badan Air langsung dari Eloquent Database (FR17, FR18, FR19, FR20)
        try {
            $samplePetugas = Petugas::query()->orderBy('id')->get();
        } catch (\Throwable) {
            $samplePetugas = collect();
        }

        // Integrasikan prediksi model ML terlatih (.pkl / .h5) ke setiap titik pantau awal
        $mlMeta = $predictionService->getModelMetadata();
        $forecastMap = $predictionService->getPhbV3ForecastMap();

        $sampleSpots = $sampleSpots->map(function (object $spot) use ($forecastMap): object {
            $spotId = isset($spot->id_spot) ? (int) $spot->id_spot : null;
            $spotKey = strtoupper(trim((string) ($spot->lps ?? '')));
            $fc = ($spotId !== null && isset($forecastMap['by_id'][$spotId]))
                ? $forecastMap['by_id'][$spotId]
                : ($forecastMap['by_name'][$spotKey] ?? null);

            $predM3 = isset($fc['prediksi_hari_pertama_m3'])
                ? round((float) $fc['prediksi_hari_pertama_m3'], 2)
                : (isset($fc['rata_prediksi_harian_m3']) ? round((float) $fc['rata_prediksi_harian_m3'], 2) : 1.1);

            $status = $predM3 >= 2.2 ? 'siaga' : ($predM3 >= 1.5 ? 'waspada' : 'normal');
            $spot->ml_prediksi_m3 = $predM3;
            $spot->ml_rata_30hari_m3 = isset($fc['total_prediksi_30hari_m3']) ? round((float) $fc['total_prediksi_30hari_m3'], 2) : round($predM3 * 30, 2);
            $spot->ml_status = $status;
            $spot->ml_truk = max(1, (int) ceil($predM3 / 16));
            $spot->ml_beban_persen = min(98, max(12, (int) round(($predM3 / 4.0) * 100)));
            $spot->ml_in_history = (bool) ($fc['ada_di_histori_sipeka'] ?? false);

            return $spot;
        });

        $mlInitialDaily = null;
        $mlInitialSummary = null;
        try {
            $mlInitialDaily = $predictionService->getDailyPredictions('Semua', 'daily');
            $mlInitialSummary = $predictionService->getPredictionSummary('daily');
        } catch (\Throwable) {
            // Frontend tetap dapat memuat via /ml/predict/* atau fallback kalibrasi
        }

        $sipekaMlConfig = [
            'meta' => $mlMeta,
            'initialDaily' => $mlInitialDaily,
            'initialSummary' => $mlInitialSummary,
            'endpoints' => [
                'health' => '/ml/health',
                'daily' => '/ml/predict/daily',
                'summary' => '/ml/predict/summary',
                'titik' => '/ml/predict/titik',
                'spots' => '/ml/spots',
                'laporan' => '/laporan',
                'petugas' => '/petugas',
                'adminSpots' => '/admin/spots',
                'boundaries' => asset('geo/jakarta_boundaries.geojson'),
            ],
            'spots' => $sampleSpots->values()->all(),
            'totalSpots' => $totalSpots,
        ];

        return view('dashboard', compact(
            'totalSpots',
            'sampleSpots',
            'sampleReports',
            'samplePetugas',
            'mlMeta',
            'mlInitialDaily',
            'mlInitialSummary',
            'sipekaMlConfig'
        ));
    }
}
