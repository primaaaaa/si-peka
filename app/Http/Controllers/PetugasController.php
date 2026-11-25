<?php

namespace App\Http\Controllers;

use App\Models\Petugas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PetugasController extends Controller
{
    /**
     * Ambil seluruh data master petugas (FR17).
     */
    public function index(): JsonResponse
    {
        $petugas = Petugas::query()->orderBy('id')->get();

        return response()->json([
            'success' => true,
            'data' => $petugas,
        ]);
    }

    /**
     * Tambah petugas baru (FR18).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'nullable|string|max:20|unique:petugas,id',
            'nama' => 'required|string|max:255',
            'wilayah' => 'required|string|max:100',
            'posko' => 'required|string|max:255',
            'telepon' => 'required|string|max:50',
            'status' => 'nullable|string|in:Aktif,Standby,Cuti',
            'tugas_aktif' => 'nullable|string|max:255',
        ]);

        if (empty($validated['id'])) {
            $lastPetugas = Petugas::query()
                ->where('id', 'LIKE', 'P-%')
                ->orderBy('id', 'desc')
                ->first();

            $nextNum = 1;
            if ($lastPetugas && preg_match('/P-(\d+)/', $lastPetugas->id, $matches)) {
                $nextNum = ((int) $matches[1]) + 1;
            }
            $validated['id'] = sprintf('P-%03d', $nextNum);
        }

        $petugas = Petugas::create([
            'id' => $validated['id'],
            'nama' => $validated['nama'],
            'wilayah' => $validated['wilayah'],
            'posko' => $validated['posko'],
            'telepon' => $validated['telepon'],
            'status' => $validated['status'] ?? 'Aktif',
            'tugas_aktif' => $validated['tugas_aktif'] ?? '-',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Petugas baru berhasil disimpan ke database.',
            'data' => $petugas,
        ], 201);
    }

    /**
     * Edit data master petugas (FR19).
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $petugas = Petugas::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'wilayah' => 'required|string|max:100',
            'posko' => 'required|string|max:255',
            'telepon' => 'required|string|max:50',
            'status' => 'nullable|string|in:Aktif,Standby,Cuti',
            'tugas_aktif' => 'nullable|string|max:255',
        ]);

        $petugas->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data petugas berhasil diperbarui di database.',
            'data' => $petugas,
        ]);
    }

    /**
     * Hapus data master petugas (FR20).
     */
    public function destroy(string $id): JsonResponse
    {
        $petugas = Petugas::findOrFail($id);
        $petugas->delete();

        return response()->json([
            'success' => true,
            'message' => 'Petugas berhasil dihapus dari database.',
        ]);
    }
}
