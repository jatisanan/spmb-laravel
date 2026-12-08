<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianPaket extends Model
{
    use HasFactory;

    protected $fillable = [
        'jenjang_id',
        'skala_angket',
        'judul',
        'kategori_ujian',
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

    public function isSma(): bool
    {
        return str_contains(strtolower($this->jenjang?->nama ?? ''), 'sma');
    }

    public function daftarOpsi(): array
    {
        return $this->isSma() ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];
    }

    public function soalsPgKompleks()
    {
        return $this->hasMany(UjianSoalPgKompleks::class, 'ujian_paket_id');
    }

    public function soalsBenarSalah()
    {
        return $this->hasMany(UjianSoalBenarSalah::class, 'ujian_paket_id');
    }

    public function soalsAngket()
    {
        return $this->hasMany(UjianSoalAngket::class, 'ujian_paket_id');
    }

    public function soalUraians()
    {
        return $this->hasMany(UjianSoalUraian::class, 'ujian_paket_id');
    }

    public function soalsChecklist()
    {
        return $this->hasMany(UjianSoalChecklist::class, 'ujian_paket_id')->orderBy('urutan')->orderBy('id');
    }

    public function gelombangPakets()
    {
        return $this->hasMany(GelombangUjianPaket::class, 'ujian_paket_id');
    }
}