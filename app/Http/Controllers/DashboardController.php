<?php

namespace App\Http\Controllers;

use App\Models\Spot;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman utama dashboard SiPeka.
     */
    public function index()
    {
        // Ambil data spot untuk keperluan titik pantau & master lokasi
        $totalSpots = Spot::count();
        $sampleSpots = Spot::query()
            ->orderBy('id_spot')
            ->take(50)
            ->get();

        // Wilayah ringkasan
        $wilayahList = [
            'Pusat'   => ['label' => 'Jakarta Pusat',   'base' => 1050, 'color' => '#E8590C'],
            'Utara'   => ['label' => 'Jakarta Utara',   'base' => 1280, 'color' => '#1F6F54'],
            'Barat'   => ['label' => 'Jakarta Barat',   'base' => 1520, 'color' => '#3B82F6'],
            'Selatan' => ['label' => 'Jakarta Selatan', 'base' => 1490, 'color' => '#8B5CF6'],
            'Timur'   => ['label' => 'Jakarta Timur',   'base' => 1760, 'color' => '#EC4899'],
        ];

        // Contoh mock data laporan awal petugas (FR03, FR04, FR15, FR16)
        $sampleReports = [
            [
                'id' => 101,
                'spot_name' => 'Sungai Utan Kayu Jl Pengayoman',
                'wilayah' => 'Jakarta Pusat',
                'petugas' => 'Budi Santoso',
                'volume_ton' => 18.5,
                'ritase' => 2,
                'status' => 'Terverifikasi',
                'waktu' => '22 Nov 2026 08:30',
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
                'waktu' => '22 Nov 2026 10:15',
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
                'waktu' => '22 Nov 2026 13:45',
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
                'waktu' => '22 Nov 2026 15:20',
                'catatan' => 'Potensi meluap jika ada kiriman air dari hulu.',
            ],
        ];

        // Contoh mock data master petugas UPK BA (FR17, FR18, FR19, FR20)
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

        return view('dashboard', compact('totalSpots', 'sampleSpots', 'wilayahList', 'sampleReports', 'samplePetugas'));
    }
}
