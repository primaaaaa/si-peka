<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Petugas;
use App\Models\Spot;
use Database\Seeders\LaporanSeeder;
use Database\Seeders\PetugasSeeder;
use Database\Seeders\SpotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanAndPetugasCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SpotSeeder::class);
        $this->seed(PetugasSeeder::class);
        $this->seed(LaporanSeeder::class);
    }

    public function test_dashboard_renders_with_database_data(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewHas('totalSpots');
        $response->assertViewHas('sampleSpots');
        $response->assertViewHas('sampleReports');
        $response->assertViewHas('samplePetugas');

        $this->assertNotEmpty($response->viewData('sampleReports'));
        $this->assertNotEmpty($response->viewData('samplePetugas'));
    }

    public function test_laporan_crud_endpoints(): void
    {
        // 1. Create Laporan
        $createRes = $this->postJson('/laporan', [
            'spot_name' => 'Sungai Utan Kayu Jl Pengayoman',
            'volume_ton' => 12.5,
            'ritase' => 2,
            'petugas' => 'Budi Santoso',
            'catatan' => 'Pembersihan normal pasca hujan',
        ]);
        $createRes->assertStatus(201);
        $createRes->assertJsonPath('success', true);
        $laporanId = $createRes->json('data.id');
        $this->assertNotNull($laporanId);

        // 2. Update Laporan
        $updateRes = $this->putJson("/laporan/{$laporanId}", [
            'volume_ton' => 15.0,
            'ritase' => 3,
            'catatan' => 'Tambahan ritase sore',
        ]);
        $updateRes->assertStatus(200);
        $this->assertEquals(15.0, Laporan::find($laporanId)->volume_ton);

        // 3. Verifikasi Laporan
        $verifRes = $this->patchJson("/laporan/{$laporanId}/verifikasi");
        $verifRes->assertStatus(200);
        $this->assertEquals('Terverifikasi', Laporan::find($laporanId)->status);

        // 4. Delete Laporan
        $delRes = $this->deleteJson("/laporan/{$laporanId}");
        $delRes->assertStatus(200);
        $this->assertNull(Laporan::find($laporanId));
    }

    public function test_petugas_crud_endpoints(): void
    {
        // 1. Create Petugas
        $createRes = $this->postJson('/petugas', [
            'nama' => 'Joko Susilo',
            'wilayah' => 'Jakarta Timur',
            'posko' => 'Posko Matraman',
            'telepon' => '0812-9988-7766',
            'tugas_aktif' => 'Saluran PHB Utan Kayu',
        ]);
        $createRes->assertStatus(201);
        $petugasId = $createRes->json('data.id');
        $this->assertNotNull($petugasId);

        // 2. Update Petugas
        $updateRes = $this->putJson("/petugas/{$petugasId}", [
            'nama' => 'Joko Susilo Updated',
            'wilayah' => 'Jakarta Timur',
            'posko' => 'Posko Matraman',
            'telepon' => '0812-9988-7766',
            'status' => 'Standby',
            'tugas_aktif' => 'Posko Utama',
        ]);
        $updateRes->assertStatus(200);
        $this->assertEquals('Joko Susilo Updated', Petugas::find($petugasId)->nama);
        $this->assertEquals('Standby', Petugas::find($petugasId)->status);

        // 3. Delete Petugas
        $delRes = $this->deleteJson("/petugas/{$petugasId}");
        $delRes->assertStatus(200);
        $this->assertNull(Petugas::find($petugasId));
    }

    public function test_spot_crud_endpoints(): void
    {
        // 1. Create Spot
        $createRes = $this->postJson('/admin/spots', [
            'lps' => 'Kali Anyar Baru Testing',
            'wilayah_grup' => 'Jakarta Barat',
            'kab' => 'Jakarta Barat',
            'kec' => 'Tambora',
            'kel' => 'Kali Anyar',
            'status_lahan' => 'Pemda',
            'luas_lahan' => 300,
            'alat_berat' => 'Excavator Mini',
            'lat' => -6.1550,
            'lng' => 106.8010,
        ]);
        $createRes->assertStatus(201);
        $spotId = $createRes->json('data.id_spot');
        $this->assertNotNull($spotId);

        // 2. Update Spot
        $updateRes = $this->putJson("/admin/spots/{$spotId}", [
            'lps' => 'Kali Anyar Baru Testing (Revisi)',
            'wilayah_grup' => 'Jakarta Barat',
            'kab' => 'Jakarta Barat',
            'kec' => 'Tambora',
            'kel' => 'Kali Anyar',
            'status_lahan' => 'Pemda',
            'luas_lahan' => 350,
            'lat' => -6.1550,
            'lng' => 106.8010,
        ]);
        $updateRes->assertStatus(200);
        $this->assertEquals('Kali Anyar Baru Testing (Revisi)', Spot::find($spotId)->lps);

        // 3. Delete Spot
        $delRes = $this->deleteJson("/admin/spots/{$spotId}");
        $delRes->assertStatus(200);
        $this->assertNull(Spot::find($spotId));
    }
}
