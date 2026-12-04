<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianSoal extends Model
{
    use HasFactory;

    protected $fillable = [
        'ujian_paket_id',
        'urutan',
        'pertanyaan',
        'gambar',
        'opsi_a',
        'gambar_opsi_a',
        'opsi_b',
        'gambar_opsi_b',
        'opsi_c',
        'gambar_opsi_c',
        'opsi_d',
        'gambar_opsi_d',
        'opsi_e',
        'gambar_opsi_e',
        'kunci_jawaban',
        'bobot_nilai',
    ];

    public function paket()
    {
        return $this->belongsTo(UjianPaket::class, 'ujian_paket_id');
    }
}