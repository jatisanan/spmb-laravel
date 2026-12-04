<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianPaket extends Model
{
    use HasFactory;

    protected $fillable = [
        'jenjang_id',
        'judul',
        'deskripsi',
        'durasi_menit',
        'acak_soal',
        'acak_opsi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'acak_soal' => 'boolean',
            'acak_opsi' => 'boolean',
            'aktif'     => 'boolean',
        ];
    }

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function soals()
    {
        return $this->hasMany(UjianSoal::class)->orderBy('urutan')->orderBy('id');
    }

    public function sesis()
    {
        return $this->hasMany(UjianSesi::class);
    }

    /**
     * Helper otomatis: apakah paket ini untuk SMA (5 opsi A-E) atau SMP (4 opsi A-D)
     */
    public function isSma(): bool
    {
        return str_contains(strtolower($this->jenjang?->nama ?? ''), 'sma');
    }

    public function daftarOpsi(): array
    {
        return $this->isSma() ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];
    }
}