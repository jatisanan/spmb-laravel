<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianSoalChecklist extends Model
{
    use HasFactory;

    protected $table = 'ujian_soals_checklist';

    protected $fillable = [
        'ujian_paket_id',
        'pertanyaan',
        'gambar',
        'items_json',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'items_json' => 'array',
        ];
    }

    public function paket()
    {
        return $this->belongsTo(UjianPaket::class, 'ujian_paket_id');
    }
}