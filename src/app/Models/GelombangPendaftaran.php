<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GelombangPendaftaran extends Model
{
    protected $fillable = [
        'jenjang_id', 'nama', 'tanggal_mulai', 'tanggal_selesai',
        'tanggal_ujian', 'biaya', 'catatan', 'aktif',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'tanggal_ujian' => 'date',
        'biaya' => 'decimal:2',
        'aktif' => 'boolean',
    ];

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function infoPembayaran()
    {
        return $this->hasOne(InfoPembayaran::class, 'gelombang_id');
    }

    public function pendaftarans()
    {
        return $this->hasMany(Pendaftaran::class, 'gelombang_id');
    }

    public function isOpen(): bool
    {
        return $this->aktif && now()->between($this->tanggal_mulai, $this->tanggal_selesai);
    }

    public function gelombangPakets()
    {
        return $this->hasMany(GelombangUjianPaket::class, 'gelombang_id')->orderBy('tahap_ke');
    }

    public function ujianPakets()
    {
        return $this->belongsToMany(UjianPaket::class, 'gelombang_ujian_pakets', 'gelombang_id', 'ujian_paket_id')
                    ->withPivot('tahap_ke')
                    ->orderBy('tahap_ke');
    }
    
}