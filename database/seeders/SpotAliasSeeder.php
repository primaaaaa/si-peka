<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SpotAliasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $filePath = database_path('seeders/data/spot_aliases.json');

        if (!File::exists($filePath)) {
            $this->command->error("File spot_aliases.json tidak ditemukan!");
            return;
        }

        $raw = json_decode(File::get($filePath), true);
        if (empty($raw)) {
            $this->command->warn("Data spot_aliases.json kosong!");
            return;
        }

        $this->command->info("Menyiapkan " . count($raw) . " pemetaan alias titik model...");

        $now = now();
        $records = [];
        foreach ($raw as $item) {
            $records[] = [
                'id_spot'          => (int) $item['id_spot'],
                'nama_fitur_model' => (string) $item['nama_fitur_model'],
                'bobot'            => (float) ($item['bobot'] ?? 1.00),
                'created_at'       => $now,
                'updated_at'       => $now,
            ];
        }

        DB::table('spot_aliases')->truncate();

        foreach (array_chunk($records, 300) as $chunk) {
            DB::table('spot_aliases')->insert($chunk);
        }

        $this->command->info("Berhasil mengimpor " . count($records) . " alias titik model ke tabel spot_aliases!");
    }
}
