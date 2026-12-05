<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianSoalBenarSalah extends Model
{
    use HasFactory;

    protected $table = 'ujian_soals_benar_salah';

    protected $fillable = [
        'ujian_paket_id',
        'pernyataan',
        'gambar',
        'kunci_jawaban',
        'bobot_nilai',
        'urutan',
    ];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(UjianPaket::class, 'ujian_paket_id');
    }
}