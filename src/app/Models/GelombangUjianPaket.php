<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GelombangUjianPaket extends Model
{
    use HasFactory;

    protected $table = 'gelombang_ujian_pakets';

    protected $fillable = [
        'gelombang_id',
        'ujian_paket_id',
        'tahap_ke',
    ];

    public function gelombang(): BelongsTo
    {
        // Gunakan GelombangPendaftaran, bukan Gelombang
        return $this->belongsTo(GelombangPendaftaran::class, 'gelombang_id');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(UjianPaket::class, 'ujian_paket_id');
    }
}