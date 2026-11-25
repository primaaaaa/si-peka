<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Petugas extends Model
{
    use HasFactory;

    protected $table = 'petugas';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'nama',
        'wilayah',
        'posko',
        'telepon',
        'status',
        'tugas_aktif',
    ];

    /**
     * Relasi ke akun login user petugas.
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'petugas_id', 'id');
    }

    /**
     * Relasi ke laporan yang dibuat oleh petugas ini berdasarkan nama.
     */
    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class, 'petugas', 'nama');
    }
}
