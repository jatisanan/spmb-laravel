<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianSesi extends Model
{
    use HasFactory;

    protected $fillable = [
        'pendaftaran_id',
        'ujian_paket_id',
        'judul_paket_snapshot', // <-- 1. DITAMBAHKAN
        'waktu_mulai',
        'waktu_selesai_seharusnya',
        'waktu_submit',
        'status',
        'jumlah_benar',
        'jumlah_salah',
        'jumlah_kosong',
        'skor_akhir',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai'              => 'datetime',
            'waktu_selesai_seharusnya' => 'datetime',
            'waktu_submit'             => 'datetime',
            'skor_akhir'               => 'decimal:2',
        ];
    }

    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function paket()
    {
        return $this->belongsTo(UjianPaket::class, 'ujian_paket_id');
    }

    public function jawabans()
    {
        return $this->hasMany(UjianJawaban::class)->orderBy('nomor_urut');
    }
}