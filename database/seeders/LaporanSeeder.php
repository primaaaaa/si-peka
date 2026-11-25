<?php

namespace Database\Seeders;

use App\Models\Laporan;
use Illuminate\Database\Seeder;

class LaporanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'id' => 101,
                'id_spot' => 1,
                'spot_name' => 'Sungai Utan Kayu Jl Pengayoman',
                'wilayah' => 'Jakarta Pusat',
                'petugas' => 'Budi Santoso',
                'volume_ton' => 18.5,
                'ritase' => 2,
                'status' => 'Terverifikasi',
                'waktu' => '23 Nov 2026 08:30',
                'kondisi' => 'Sedimen Tebal',
                'catatan' => 'Banyak sampah plastik dan ranting kayu setelah hujan malam.',
            ],
            [
                'id' => 102,
                'id_spot' => 2,
                'spot_name' => 'Kali Grogol (Patal Senayan)',
                'wilayah' => 'Jakarta Selatan',
                'petugas' => 'Ahmad Fauzi',
                'volume_ton' => 24.0,
                'ritase' => 3,
                'status' => 'Pending',
                'waktu' => '23 Nov 2026 10:15',
                'kondisi' => 'Sedimen Tebal',
                'catatan' => 'Membutuhkan alat berat tambahan karena sedimentasi tebal.',
            ],
            [
                'id' => 103,
                'id_spot' => 3,
                'spot_name' => 'Waduk Melati',
                'wilayah' => 'Jakarta Pusat',
                'petugas' => 'Dedi Irawan',
                'volume_ton' => 14.2,
                'ritase' => 1,
                'status' => 'Terverifikasi',
                'waktu' => '23 Nov 2026 11:45',
                'kondisi' => 'Normal',
                'catatan' => 'Kondisi air surut, pembersihan rutin berjalan lancar.',
            ],
            [
                'id' => 104,
                'id_spot' => 4,
                'spot_name' => 'Saluran PHB Boulevard Barat',
                'wilayah' => 'Jakarta Utara',
                'petugas' => 'Siti Rohani',
                'volume_ton' => 29.8,
                'ritase' => 3,
                'status' => 'Siaga',
                'waktu' => '23 Nov 2026 13:20',
                'kondisi' => 'Siaga Luapan',
                'catatan' => 'Potensi meluap jika ada kiriman air dari hulu.',
            ],
        ];

        foreach ($data as $item) {
            Laporan::updateOrCreate(['id' => $item['id']], $item);
        }
    }
}
