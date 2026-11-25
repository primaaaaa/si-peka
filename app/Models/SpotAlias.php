<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpotAlias extends Model
{
    use HasFactory;

    protected $table = 'spot_aliases';

    protected $fillable = [
        'id_spot',
        'nama_fitur_model',
        'bobot',
    ];

    protected $casts = [
        'id_spot' => 'integer',
        'bobot' => 'decimal:2',
    ];

    /**
     * Relasi ke titik pantau spot master.
     */
    public function spot(): BelongsTo
    {
        return $this->belongsTo(Spot::class, 'id_spot', 'id_spot');
    }
}
