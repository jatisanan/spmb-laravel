<?php

namespace App\Http\Controllers\Admin\Cbt;

use App\Http\Controllers\Controller;
use App\Models\GelombangPendaftaran;
use App\Models\GelombangUjianPaket;
use Illuminate\Http\Request;

class GelombangUjianPaketController extends Controller
{
    // Menyimpan penugasan paket ke gelombang tertentu dengan nomor tahap
    public function store(Request $request, GelombangPendaftaran $gelombang)
    {
        $data = $request->validate([
            'ujian_paket_id' => 'required|exists:ujian_pakets,id',
            'tahap_ke'       => 'required|integer|min:1',
        ]);

        // Cek apakah paket ujian sudah pernah ditambahkan ke gelombang ini
        $exists = GelombangUjianPaket::where('gelombang_id', $gelombang->id)
            ->where('ujian_paket_id', $data['ujian_paket_id'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'Paket ujian tersebut sudah terdaftar di gelombang ini.');
        }

        GelombangUjianPaket::create([
            'gelombang_id'   => $gelombang->id,
            'ujian_paket_id' => $data['ujian_paket_id'],
            'tahap_ke'       => $data['tahap_ke'],
        ]);

        return back()->with('success', 'Paket ujian berhasil dimasukkan ke tahapan gelombang.');
    }

    // Menghapus paket dari tahapan gelombang
    public function destroy(GelombangUjianPaket $gelombangPaket)
    {
        $gelombangPaket->delete();

        return back()->with('success', 'Paket ujian berhasil dihapus dari tahapan gelombang.');
    }
}