<?php

namespace App\Http\Controllers;

use App\Models\Spot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SpotController extends Controller
{
    /**
     * Ambil data spot dengan pagination / pencarian (FR11).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Spot::query();

        if ($request->filled('wilayah')) {
            $query->where('wilayah_grup', 'LIKE', '%' . $request->query('wilayah') . '%');
        }

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('lps', 'LIKE', "%{$q}%")
                    ->orWhere('kel', 'LIKE', "%{$q}%")
                    ->orWhere('kec', 'LIKE', "%{$q}%")
                    ->orWhere('nama_koordinator', 'LIKE', "%{$q}%");
            });
        }

        $spots = $query->orderBy('id_spot')->paginate(50);

        return response()->json([
            'success' => true,
            'data' => $spots,
        ]);
    }

    /**
     * Tambah data master lokasi baru (FR06, FR12).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lps' => 'required|string|max:255',
            'wilayah_grup' => 'required|string|max:100',
            'kab' => 'required|string|max:100',
            'kec' => 'nullable|string|max:100',
            'kel' => 'required|string|max:100',
            'status_lahan' => 'nullable|string|in:Pemda,Pengembang',
            'luas_lahan' => 'nullable|integer|min:0',
            'alat_berat' => 'nullable|string|max:100',
            'truk' => 'nullable|string|max:100',
            'nama_koordinator' => 'nullable|string|max:255',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
            'kat' => 'nullable|string|max:100',
        ]);

        $maxId = Spot::max('id_spot') ?? 0;
        $validated['id_spot'] = $maxId + 1;
        $wilUpper = strtoupper($validated['wilayah_grup']);
        $validated['kode_kab'] = match (true) {
            str_contains($wilUpper, 'PUSAT') => 3171,
            str_contains($wilUpper, 'UTARA') => 3172,
            str_contains($wilUpper, 'BARAT') => 3173,
            str_contains($wilUpper, 'SELATAN') => 3174,
            str_contains($wilUpper, 'TIMUR') => 3175,
            default => 3100,
        };
        $validated['status_lahan'] = $validated['status_lahan'] ?? 'Pemda';
        
        // Normalisasi enum alat_berat sesuai schema ('Ya', 'Tidak', 'Tidak Diketahui')
        $rawAlat = $validated['alat_berat'] ?? 'Tidak';
        if (in_array($rawAlat, ['Ya', 'Tidak', 'Tidak Diketahui'], true)) {
            $validated['alat_berat'] = $rawAlat;
        } else {
            $validated['alat_berat'] = (! empty($rawAlat) && ! in_array(strtolower($rawAlat), ['tidak', 'tidak ada', '-', 'none'], true)) ? 'Ya' : 'Tidak';
        }

        // Normalisasi enum truk
        $rawTruk = $validated['truk'] ?? 'Tidak Diketahui';
        $validated['truk'] = in_array($rawTruk, ['Ya', 'Tidak', 'Tidak Diketahui'], true) ? $rawTruk : 'Tidak Diketahui';

        // Normalisasi enum kat
        $rawKat = $validated['kat'] ?? 'Rutin';
        $validated['kat'] = in_array($rawKat, ['Rutin', 'Khusus'], true) ? $rawKat : 'Rutin';

        $validated['foto_url'] = '';
        $validated['marker_icon'] = '';

        $spot = Spot::create($validated);
        Cache::store('file')->forget('sipeka_all_spots_ml_v1');
        Cache::store('file')->increment('sipeka_spots_v');

        return response()->json([
            'success' => true,
            'message' => 'Titik lokasi baru berhasil ditambahkan ke database.',
            'data' => $spot,
        ], 201);
    }

    /**
     * Edit data master lokasi (FR13).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $spot = Spot::findOrFail($id);

        $validated = $request->validate([
            'lps' => 'required|string|max:255',
            'wilayah_grup' => 'required|string|max:100',
            'kab' => 'required|string|max:100',
            'kec' => 'nullable|string|max:100',
            'kel' => 'required|string|max:100',
            'status_lahan' => 'nullable|string|in:Pemda,Pengembang',
            'luas_lahan' => 'nullable|integer|min:0',
            'alat_berat' => 'nullable|string|max:100',
            'truk' => 'nullable|string|max:100',
            'nama_koordinator' => 'nullable|string|max:255',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        $wilUpper = strtoupper($validated['wilayah_grup']);
        $validated['kode_kab'] = match (true) {
            str_contains($wilUpper, 'PUSAT') => 3171,
            str_contains($wilUpper, 'UTARA') => 3172,
            str_contains($wilUpper, 'BARAT') => 3173,
            str_contains($wilUpper, 'SELATAN') => 3174,
            str_contains($wilUpper, 'TIMUR') => 3175,
            default => $spot->kode_kab,
        };

        // Normalisasi enum alat_berat jika ada
        if (isset($validated['alat_berat'])) {
            $rawAlat = $validated['alat_berat'];
            if (! in_array($rawAlat, ['Ya', 'Tidak', 'Tidak Diketahui'], true)) {
                $validated['alat_berat'] = (! empty($rawAlat) && ! in_array(strtolower($rawAlat), ['tidak', 'tidak ada', '-', 'none'], true)) ? 'Ya' : 'Tidak';
            }
        }

        // Normalisasi enum truk jika ada
        if (isset($validated['truk'])) {
            $rawTruk = $validated['truk'];
            $validated['truk'] = in_array($rawTruk, ['Ya', 'Tidak', 'Tidak Diketahui'], true) ? $rawTruk : $spot->truk;
        }

        $spot->update($validated);
        Cache::store('file')->forget('sipeka_all_spots_ml_v1');
        Cache::store('file')->increment('sipeka_spots_v');

        return response()->json([
            'success' => true,
            'message' => 'Data titik lokasi berhasil diperbarui di database.',
            'data' => $spot,
        ]);
    }

    /**
     * Hapus data master lokasi (FR14).
     */
    public function destroy(int $id): JsonResponse
    {
        $spot = Spot::findOrFail($id);
        $spot->delete();
        Cache::store('file')->forget('sipeka_all_spots_ml_v1');
        Cache::store('file')->increment('sipeka_spots_v');

        return response()->json([
            'success' => true,
            'message' => 'Titik lokasi berhasil dihapus dari database.',
        ]);
    }
}
