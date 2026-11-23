<?php

namespace App\Http\Controllers;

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

        // 1. Coba ambil 12 titik awal dari Database Eloquent (sisanya dimuat asinkron via /ml/spots)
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

        // 3. Fallback darurat jika file JSON juga tidak terbaca
        if ($sampleSpots->isEmpty()) {
            $totalSpots = 5;
            $sampleSpots = collect([
                (object) [
                    'id_spot' => 1,
                    'kode_kab' => 3171,
                    'wilayah_grup' => 'Jakarta Pusat',
                    'lps' => 'Sungai Utan Kayu Jl Pengayoman',
                    'kab' => 'Jakarta Pusat',
                    'kec' => 'Cempaka Putih',
                    'kel' => 'Rawasari',
                    'status_lahan' => 'Pemda',
                    'luas_lahan' => 450,
                    'alat_berat' => 'Excavator Mini',
                    'truk' => 'Truk Tipper 16 Ton',
                    'nama_koordinator' => 'Budi Santoso',
                    'lat' => -6.1854,
                    'lng' => 106.8682,
                    'kat' => 'Saluran PHB',
                ],
                (object) [
                    'id_spot' => 2,
                    'kode_kab' => 3174,
                    'wilayah_grup' => 'Jakarta Selatan',
                    'lps' => 'Kali Grogol (Patal Senayan)',
                    'kab' => 'Jakarta Selatan',
                    'kec' => 'Kebayoran Lama',
                    'kel' => 'Grogol Utara',
                    'status_lahan' => 'Pemda',
                    'luas_lahan' => 600,
                    'alat_berat' => 'Excavator Long Arm',
                    'truk' => 'Truk Tipper 16 Ton',
                    'nama_koordinator' => 'Ahmad Fauzi',
                    'lat' => -6.2215,
                    'lng' => 106.7978,
                    'kat' => 'Sungai',
                ],
                (object) [
                    'id_spot' => 3,
                    'kode_kab' => 3171,
                    'wilayah_grup' => 'Jakarta Pusat',
                    'lps' => 'Waduk Melati',
                    'kab' => 'Jakarta Pusat',
                    'kec' => 'Tanah Abang',
                    'kel' => 'Kebon Melati',
                    'status_lahan' => 'Pemda',
                    'luas_lahan' => 1200,
                    'alat_berat' => 'Ponton Ampibi',
                    'truk' => 'Truk Tipper 16 Ton',
                    'nama_koordinator' => 'Dedi Irawan',
                    'lat' => -6.1989,
                    'lng' => 106.8201,
                    'kat' => 'Waduk',
                ],
                (object) [
                    'id_spot' => 4,
                    'kode_kab' => 3172,
                    'wilayah_grup' => 'Jakarta Utara',
                    'lps' => 'Saluran PHB Boulevard Barat',
                    'kab' => 'Jakarta Utara',
                    'kec' => 'Kelapa Gading',
                    'kel' => 'Kelapa Gading Barat',
                    'status_lahan' => 'Pemda',
                    'luas_lahan' => 500,
                    'alat_berat' => 'Tidak',
                    'truk' => 'Truk Konveksi',
                    'nama_koordinator' => 'Siti Rohani',
                    'lat' => -6.1552,
                    'lng' => 106.8920,
                    'kat' => 'Saluran PHB',
                ],
                (object) [
                    'id_spot' => 5,
                    'kode_kab' => 3175,
                    'wilayah_grup' => 'Jakarta Timur',
                    'lps' => 'Kali Cipinang (Posko Duren Sawit)',
                    'kab' => 'Jakarta Timur',
                    'kec' => 'Duren Sawit',
                    'kel' => 'Pondok Bambu',
                    'status_lahan' => 'Pemda',
                    'luas_lahan' => 800,
                    'alat_berat' => 'Excavator Spider',
                    'truk' => 'Truk Tipper 16 Ton',
                    'nama_koordinator' => 'Hendra Pratama',
                    'lat' => -6.2341,
                    'lng' => 106.9012,
                    'kat' => 'Sungai',
                ],
            ]);
        }

        // Wilayah ringkasan
        $wilayahList = [
            'Pusat'   => ['label' => 'Jakarta Pusat',   'base' => 1050, 'color' => '#EA580C'],
            'Utara'   => ['label' => 'Jakarta Utara',   'base' => 1280, 'color' => '#059669'],
            'Barat'   => ['label' => 'Jakarta Barat',   'base' => 1520, 'color' => '#2563EB'],
            'Selatan' => ['label' => 'Jakarta Selatan', 'base' => 1490, 'color' => '#7C3AED'],
            'Timur'   => ['label' => 'Jakarta Timur',   'base' => 1760, 'color' => '#DB2777'],
        ];

        // Mock data laporan awal petugas (FR03, FR04, FR15, FR16)
        $sampleReports = [
            [
                'id' => 101,
                'spot_name' => 'Sungai Utan Kayu Jl Pengayoman',
                'wilayah' => 'Jakarta Pusat',
                'petugas' => 'Budi Santoso',
                'volume_ton' => 18.5,
                'ritase' => 2,
                'status' => 'Terverifikasi',
                'waktu' => '23 Nov 2026 08:30',
                'catatan' => 'Banyak sampah plastik dan ranting kayu setelah hujan malam.',
            ],
            [
                'id' => 102,
                'spot_name' => 'Kali Grogol (Patal Senayan)',
                'wilayah' => 'Jakarta Selatan',
                'petugas' => 'Ahmad Fauzi',
                'volume_ton' => 24.0,
                'ritase' => 3,
                'status' => 'Pending',
                'waktu' => '23 Nov 2026 10:15',
                'catatan' => 'Membutuhkan alat berat tambahan karena sedimentasi tebal.',
            ],
            [
                'id' => 103,
                'spot_name' => 'Waduk Melati',
                'wilayah' => 'Jakarta Pusat',
                'petugas' => 'Dedi Irawan',
                'volume_ton' => 14.2,
                'ritase' => 1,
                'status' => 'Terverifikasi',
                'waktu' => '23 Nov 2026 11:45',
                'catatan' => 'Kondisi air surut, pembersihan rutin berjalan lancar.',
            ],
            [
                'id' => 104,
                'spot_name' => 'Saluran PHB Boulevard Barat',
                'wilayah' => 'Jakarta Utara',
                'petugas' => 'Siti Rohani',
                'volume_ton' => 29.8,
                'ritase' => 3,
                'status' => 'Siaga',
                'waktu' => '23 Nov 2026 13:20',
                'catatan' => 'Potensi meluap jika ada kiriman air dari hulu.',
            ],
        ];

        // Mock data master petugas UPK BA (FR17, FR18, FR19, FR20)
        $samplePetugas = [
            [
                'id' => 'P-001',
                'nama' => 'Budi Santoso',
                'wilayah' => 'Jakarta Pusat',
                'posko' => 'Posko Cempaka Putih',
                'telepon' => '0812-3456-7890',
                'status' => 'Aktif',
                'tugas_aktif' => 'Sungai Utan Kayu',
            ],
            [
                'id' => 'P-002',
                'nama' => 'Ahmad Fauzi',
                'wilayah' => 'Jakarta Selatan',
                'posko' => 'Posko Kebayoran Lama',
                'telepon' => '0813-9876-5432',
                'status' => 'Aktif',
                'tugas_aktif' => 'Kali Grogol',
            ],
            [
                'id' => 'P-003',
                'nama' => 'Dedi Irawan',
                'wilayah' => 'Jakarta Barat',
                'posko' => 'Posko Grogol Petamburan',
                'telepon' => '0818-1122-3344',
                'status' => 'Aktif',
                'tugas_aktif' => 'Kali Pesanggrahan',
            ],
            [
                'id' => 'P-004',
                'nama' => 'Siti Rohani',
                'wilayah' => 'Jakarta Utara',
                'posko' => 'Posko Cilincing',
                'telepon' => '0815-5566-7788',
                'status' => 'Cuti',
                'tugas_aktif' => '-',
            ],
            [
                'id' => 'P-005',
                'nama' => 'Hendra Pratama',
                'wilayah' => 'Jakarta Timur',
                'posko' => 'Posko Duren Sawit',
                'telepon' => '0819-9988-7766',
                'status' => 'Aktif',
                'tugas_aktif' => 'Kali Cipinang',
            ],
        ];

        // Integrasikan prediksi model ML terlatih (.pkl / .h5) ke setiap titik pantau & ringkasan awal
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
                'health' => route('ml.health'),
                'daily' => route('ml.predict.daily'),
                'summary' => route('ml.predict.summary'),
                'titik' => route('ml.predict.titik'),
                'spots' => route('ml.spots'),
            ],
        ];

        return view('dashboard', compact(
            'totalSpots',
            'sampleSpots',
            'wilayahList',
            'sampleReports',
            'samplePetugas',
            'mlMeta',
            'mlInitialDaily',
            'mlInitialSummary',
            'sipekaMlConfig'
        ));
    }
}
