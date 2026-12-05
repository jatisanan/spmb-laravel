<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianJawaban extends Model
{
    use HasFactory;

    protected $fillable = [
        'ujian_sesi_id',
        'ujian_soal_id',
        'nomor_urut',
        'urutan_opsi',
        'jawaban_dipilih',
        'jawaban_teks',
        'ragu_ragu',
        'is_benar',
        'snapshot_soal',
    ];

    protected function casts(): array
    {
        return [
            'urutan_opsi'   => 'array',
            'snapshot_soal' => 'array',
            'ragu_ragu'     => 'boolean',
            'is_benar'      => 'boolean',
        ];
    }

    public function sesi()
    {
        return $this->belongsTo(UjianSesi::class, 'ujian_sesi_id');
    }

    public function soal()
    {
        return $this->belongsTo(UjianSoal::class, 'ujian_soal_id');
    }
}