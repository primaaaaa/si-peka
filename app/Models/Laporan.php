<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    use HasFactory;

    protected $table = 'laporans';

    protected $fillable = [
        'id_spot',
        'spot_name',
        'wilayah',
        'petugas_id',
        'petugas',
        'volume_ton',
        'ritase',
        'status',
        'waktu',
        'kondisi',
        'catatan',
    ];

    protected $casts = [
        'volume_ton' => 'decimal:2',
        'ritase' => 'integer',
        'id_spot' => 'integer',
    ];

    /**
     * Relasi ke titik pantau spot.
     */
    public function spot(): BelongsTo
    {
        return $this->belongsTo(Spot::class, 'id_spot', 'id_spot');
    }

    /**
     * Relasi ke profil petugas pelapor.
     */
    public function petugasRel(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'petugas_id', 'id');
    }
}
