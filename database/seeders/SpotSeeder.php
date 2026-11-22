<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SpotSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Cari lokasi file JSON (cek database/seeders/data/ dan seeders/data/)
        $candidates = [
            database_path('seeders/data/dataset_titik_phb-v3.json'),
            base_path('seeders/data/dataset_titik_phb-v3.json'),
            base_path('dataset_titik_phb-v3.json'),
        ];

        $filePath = null;
        foreach ($candidates as $candidate) {
            if (File::exists($candidate)) {
                $filePath = $candidate;
                break;
            }
        }

        if (!$filePath) {
            $this->command->error("File dataset JSON tidak ditemukan di seeders/data/!");
            return;
        }

        $jsonContent = File::get($filePath);
        $data = json_decode($jsonContent, true);

        if (empty($data)) {
            $this->command->warn("Data JSON kosong atau format tidak valid!");
            return;
        }

        $this->command->info("Menyiapkan " . count($data) . " data titik spot dari: {$filePath}");

        $now = now();
        $spots = [];

        foreach ($data as $item) {
            $spots[] = [
                'id_spot'          => $item['id'] ?? null,
                'kode_kab'         => isset($item['kode_kab']) ? (int) $item['kode_kab'] : 0,
                'wilayah_grup'     => $item['wilayah_grup'] ?? '',
                'lps'              => $item['lps'] ?? '',
                'kab'              => $item['kab'] ?? '',
                'kec'              => $item['kec'] ?? null,
                'kel'              => $item['kel'] ?? '',
                'status_lahan'     => $item['status_lahan'] ?? null,
                'luas_lahan'       => isset($item['luas_lahan']) && $item['luas_lahan'] !== null ? (int) $item['luas_lahan'] : null,
                'alat_berat'       => $item['alat_berat'] ?? 'Tidak Diketahui',
                'truk'             => $item['truk'] ?? 'Tidak Diketahui',
                'nama_koordinator' => $item['nama_koordinator'] ?? null,
                'lat'              => $item['lat'] ?? 0,
                'lng'              => $item['lng'] ?? 0,
                'kat'              => $item['kat'] ?? 'Rutin',
                'foto_url'         => $item['foto_url'] ?? null,
                'marker_icon'      => $item['marker_icon'] ?? null,
                'created_at'       => $now,
                'updated_at'       => $now,
            ];
        }

        // Truncate tabel sebelum diisi ulang agar tidak duplikat
        DB::table('spots')->truncate();

        // Chunk insert per 200 baris agar cepat dan efisien
        foreach (array_chunk($spots, 200) as $chunk) {
            DB::table('spots')->insert($chunk);
        }

        $this->command->info("Berhasil mengimpor " . count($spots) . " titik spot ke database!");
    }
}
