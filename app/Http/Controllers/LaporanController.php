<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Spot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /**
     * Ambil daftar laporan (JSON).
     */
    public function index(): JsonResponse
    {
        $laporans = Laporan::query()->latest('id')->get();

        return response()->json([
            'success' => true,
            'data' => $laporans,
        ]);
    }

    /**
     * Simpan laporan observasi baru dari petugas lapangan (FR03).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'spot_name' => 'required|string|max:255',
            'id_spot' => 'nullable|integer',
            'volume_ton' => 'required|numeric|min:0',
            'ritase' => 'required|integer|min:1',
            'petugas' => 'required|string|max:255',
            'kondisi' => 'nullable|string|max:255',
            'catatan' => 'nullable|string',
            'wilayah' => 'nullable|string|max:100',
        ]);

        // Cari spot jika ada id_spot atau nama spot
        $spot = null;
        if (! empty($validated['id_spot'])) {
            $spot = Spot::find($validated['id_spot']);
        }
        if (! $spot && ! empty($validated['spot_name'])) {
            $spot = Spot::where('lps', $validated['spot_name'])->first();
        }

        $wilayah = $validated['wilayah'] ?? ($spot?->wilayah_grup ?? 'DKI Jakarta');
        $waktu = now()->locale('id')->translatedFormat('d M Y H:i');

        $laporan = Laporan::create([
            'id_spot' => $spot?->id_spot ?? $validated['id_spot'] ?? null,
            'spot_name' => $validated['spot_name'],
            'wilayah' => $wilayah,
            'petugas' => $validated['petugas'],
            'volume_ton' => $validated['volume_ton'],
            'ritase' => $validated['ritase'],
            'status' => 'Pending',
            'waktu' => $waktu,
            'kondisi' => $validated['kondisi'] ?? 'Normal',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan observasi berhasil disimpan ke database.',
            'data' => $laporan,
        ], 201);
    }

    /**
     * Update laporan oleh petugas atau koreksi oleh admin (FR04, FR16).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $laporan = Laporan::findOrFail($id);

        $validated = $request->validate([
            'spot_name' => 'nullable|string|max:255',
            'volume_ton' => 'required|numeric|min:0',
            'ritase' => 'required|integer|min:1',
            'status' => 'nullable|string|in:Pending,Terverifikasi,Siaga',
            'catatan' => 'nullable|string',
            'kondisi' => 'nullable|string|max:255',
        ]);

        $laporan->update(array_filter([
            'spot_name' => $validated['spot_name'] ?? $laporan->spot_name,
            'volume_ton' => $validated['volume_ton'],
            'ritase' => $validated['ritase'],
            'status' => $validated['status'] ?? $laporan->status,
            'catatan' => $validated['catatan'] ?? $laporan->catatan,
            'kondisi' => $validated['kondisi'] ?? $laporan->kondisi,
        ], fn ($val) => $val !== null));

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil diperbarui di database.',
            'data' => $laporan,
        ]);
    }

    /**
     * Verifikasi laporan oleh admin (FR15).
     */
    public function verifikasi(int $id): JsonResponse
    {
        $laporan = Laporan::findOrFail($id);
        $laporan->update(['status' => 'Terverifikasi']);

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil diverifikasi.',
            'data' => $laporan,
        ]);
    }

    /**
     * Hapus laporan (FR16).
     */
    public function destroy(int $id): JsonResponse
    {
        $laporan = Laporan::findOrFail($id);
        $laporan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil dihapus dari database.',
        ]);
    }
}
