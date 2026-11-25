<?php

namespace Database\Seeders;

use App\Models\Petugas;
use Illuminate\Database\Seeder;

class PetugasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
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

        foreach ($data as $item) {
            Petugas::updateOrCreate(['id' => $item['id']], $item);
        }
    }
}
