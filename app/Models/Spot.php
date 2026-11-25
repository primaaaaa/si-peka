<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Spot extends Model
{
    use HasFactory;

    protected $table = 'spots';

    protected $primaryKey = 'id_spot';

    public $incrementing = true;

    protected $fillable = [
        'id_spot',
        'kode_kab',
        'wilayah_grup',
        'lps',
        'kab',
        'kec',
        'kel',
        'status_lahan',
        'luas_lahan',
        'alat_berat',
        'truk',
        'nama_koordinator',
        'lat',
        'lng',
        'kat',
        'foto_url',
        'marker_icon',
    ];

    protected $casts = [
        'kode_kab' => 'integer',
        'luas_lahan' => 'integer',
        'lat' => 'decimal:8',
        'lng' => 'decimal:8',
    ];

    /**
     * Relasi ke laporan observasi dan pengangkutan di titik ini.
     */
    public function laporans()
    {
        return $this->hasMany(Laporan::class, 'id_spot', 'id_spot');
    }

    /**
     * Relasi ke histori/log prediksi machine learning di titik ini.
     */
    public function prediksis()
    {
        return $this->hasMany(Prediksi::class, 'id_spot', 'id_spot');
    }

    /**
     * Relasi ke variasi alias nama fitur model machine learning (2.991 nama titik historis).
     */
    public function aliases()
    {
        return $this->hasMany(SpotAlias::class, 'id_spot', 'id_spot');
    }
}
