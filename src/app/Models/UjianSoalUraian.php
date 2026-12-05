<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianSoalUraian extends Model
{
    protected $table = 'ujian_soal_uraians';

    protected $fillable = [
        'ujian_paket_id',
        'pertanyaan',
        'pedoman_penskoran',
        'bobot',
    ];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(UjianPaket::class, 'ujian_paket_id');
    }
}