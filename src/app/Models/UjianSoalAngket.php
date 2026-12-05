<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianSoalAngket extends Model
{
    use HasFactory;

    protected $table = 'ujian_soals_angket';

    protected $fillable = [
        'ujian_paket_id',
        'pertanyaan',
        'skala_tipe',
        'urutan',
    ];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(UjianPaket::class, 'ujian_paket_id');
    }
}