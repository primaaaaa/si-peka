<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prediksi extends Model
{
    use HasFactory;

    protected $table = 'prediksis';

    protected $fillable = [
        'id_spot',
        'tanggal_prediksi',
        'rentang_waktu',
        'volume_prediksi_m3',
        'status_kedaruratan',
        'rekomendasi_truk',
        'beban_kapasitas_persen',
        'versi_model',
    ];

    protected $casts = [
        'id_spot' => 'integer',
        'tanggal_prediksi' => 'date',
        'volume_prediksi_m3' => 'decimal:2',
        'rekomendasi_truk' => 'integer',
        'beban_kapasitas_persen' => 'decimal:2',
    ];

    /**
     * Relasi ke titik pantau spot master.
     */
    public function spot(): BelongsTo
    {
        return $this->belongsTo(Spot::class, 'id_spot', 'id_spot');
    }
}
