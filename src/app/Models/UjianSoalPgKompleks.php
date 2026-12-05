<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianSoalPgKompleks extends Model
{
    use HasFactory;

    protected $table = 'ujian_soals_pg_kompleks';

    protected $fillable = [
        'ujian_paket_id',
        'pertanyaan',
        'gambar',
        'opsi_json',
        'kunci_jawaban',
        'bobot_nilai',
        'urutan',
    ];

    protected $casts = [
        'kunci_jawaban' => 'array',
    ];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(UjianPaket::class, 'ujian_paket_id');
    }
}