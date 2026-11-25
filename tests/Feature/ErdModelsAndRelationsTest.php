<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Petugas;
use App\Models\Prediksi;
use App\Models\Spot;
use App\Models\SpotAlias;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErdModelsAndRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_erd_models_and_foreign_key_relationships(): void
    {
        // 1. Buat spot master
        $spot = Spot::create([
            'id_spot' => 101,
            'kode_kab' => 71,
            'wilayah_grup' => 'KOTA ADM. JAKARTA PUSAT',
            'lps' => 'Kali Ciliwung Segmen Istiqlal',
            'kab' => 'KOTA ADM. JAKARTA PUSAT',
            'kec' => 'Sawah Besar',
            'kel' => 'Pasar Baru',
            'status_lahan' => 'Pemda',
            'luas_lahan' => 1200,
            'alat_berat' => 'Ya',
            'truk' => 'Ya',
            'nama_koordinator' => 'Ahmad Suhendra - 08123456789',
            'lat' => -6.1685,
            'lng' => 106.8315,
            'kat' => 'Rutin',
        ]);

        $this->assertDatabaseHas('spots', ['id_spot' => 101]);

        // 2. Buat petugas UPK Badan Air
        $petugas = Petugas::create([
            'id' => 'P-099',
            'nama' => 'Joko Prayitno',
            'wilayah' => 'Jakarta Pusat',
            'posko' => 'Posko Istiqlal',
            'telepon' => '081298765432',
            'status' => 'Aktif',
            'tugas_aktif' => 'Kali Ciliwung Segmen Istiqlal',
        ]);

        $this->assertDatabaseHas('petugas', ['id' => 'P-099']);

        // 3. Buat user login dengan role petugas yang berelasi ke profil petugas
        $userPetugas = User::create([
            'name' => 'Joko Prayitno',
            'email' => 'joko@sipeka.id',
            'password' => bcrypt('password123'),
            'role' => 'petugas',
            'petugas_id' => $petugas->id,
        ]);

        $this->assertTrue($userPetugas->isPetugas());
        $this->assertFalse($userPetugas->isAdmin());
        $this->assertEquals('P-099', $userPetugas->petugas->id);
        $this->assertEquals('joko@sipeka.id', $petugas->user->email);

        // 4. Buat user admin
        $userAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@sipeka.id',
            'password' => bcrypt('secret123'),
            'role' => 'admin',
        ]);

        $this->assertTrue($userAdmin->isAdmin());
        $this->assertFalse($userAdmin->isPetugas());

        // 5. Buat log prediksi ML pada spot
        $prediksi = Prediksi::create([
            'id_spot' => $spot->id_spot,
            'tanggal_prediksi' => now()->addDay()->toDateString(),
            'rentang_waktu' => 'Harian',
            'volume_prediksi_m3' => 2.45,
            'status_kedaruratan' => 'Siaga',
            'rekomendasi_truk' => 2,
            'beban_kapasitas_persen' => 78.50,
            'versi_model' => 'LinearRegression v2',
        ]);

        $this->assertEquals(101, $prediksi->spot->id_spot);
        $this->assertCount(1, $spot->prediksis);

        // 6. Buat alias nama model pada spot
        $alias = SpotAlias::create([
            'id_spot' => $spot->id_spot,
            'nama_fitur_model' => 'KALI CILIWUNG ISTIQLAL',
            'bobot' => 1.00,
        ]);

        $this->assertEquals(101, $alias->spot->id_spot);
        $this->assertCount(1, $spot->aliases);

        // 7. Buat laporan lapangan dengan relasi ke spot dan petugas
        $laporan = Laporan::create([
            'id_spot' => $spot->id_spot,
            'spot_name' => $spot->lps,
            'wilayah' => 'Jakarta Pusat',
            'petugas_id' => $petugas->id,
            'petugas' => $petugas->nama,
            'volume_ton' => 3.20,
            'ritase' => 1,
            'status' => 'Pending',
            'waktu' => 'Pagi (08:30 WIB)',
            'kondisi' => 'Normal',
            'catatan' => 'Debit air normal, sampah didominasi plastik dan ranting.',
        ]);

        $this->assertEquals(101, $laporan->spot->id_spot);
        $this->assertEquals('P-099', $laporan->petugasRel->id);
        $this->assertCount(1, $spot->laporans);
    }
}
