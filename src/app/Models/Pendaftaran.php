<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    use HasFactory;

    protected $fillable = [
        'nomor_pendaftaran',
        'user_id',
        'jenjang_id',
        'gelombang_id',
        'nama_lengkap',
        'nisn',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'asal_sekolah',
        'alamat',
        'no_whatsapp',
        'email',
        'nama_ayah',
        'nama_ibu',
        'status_verifikasi',
        'catatan_verifikasi',
        'status_ujian',
        'metode_ujian',
        'ujian_paket_id',
        'tanggal_ujian',
        'link_ujian',
        'nilai_ujian',
        'status_kelulusan',
        'status_daftar_ulang',
        'tanggal_daftar_ulang',
        'link_daftar_ulang',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_ujian' => 'date',
            'tanggal_daftar_ulang' => 'date',
        ];
    }

    /**
     * Sinkronisasi email dua arah: saat pendaftaran.email berubah,
     * users.email ikut berubah (kalau ada user terkait).
     */
    protected static function booted(): void
    {
        static::updated(function (Pendaftaran $pendaftaran) {
            if ($pendaftaran->wasChanged('email') && $pendaftaran->user) {
                $pendaftaran->user->updateQuietly(['email' => $pendaftaran->email]);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ujianPakets()
    {
        return $this->belongsToMany(UjianPaket::class, 'pendaftaran_ujian_paket', 'pendaftaran_id', 'ujian_paket_id')
                    ->withPivot(['status_pengerjaan', 'nilai'])
                    ->withTimestamps();
    }

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function gelombang()
    {
        return $this->belongsTo(GelombangPendaftaran::class, 'gelombang_id');
    }

    public function berkas()
    {
        return $this->hasMany(BerkasPendaftaran::class);
    }

    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class);
    }

    public function ujianPaket()
    {
        return $this->belongsTo(UjianPaket::class, 'ujian_paket_id');
    }

    public function ujianSesi()
    {
        return $this->hasOne(UjianSesi::class)->latestOfMany();
    }

    // Relasi ke Sesi Ujian CBT
    public function ujianSesis()
    {
        return $this->hasMany(UjianSesi::class, 'pendaftaran_id');
    }

    public static function generateNomor(string $kodeJenjang): string
    {
        $tahun = date('Y');
        $prefix = "SPMB-{$tahun}-{$kodeJenjang}-";

        $last = self::where('nomor_pendaftaran', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->first();

        $nextNum = $last
            ? ((int) substr($last->nomor_pendaftaran, -4)) + 1
            : 1;

        return $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
    }
}