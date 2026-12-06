<?php

namespace App\Http\Controllers\Admin\Cbt;

use App\Http\Controllers\Controller;
use App\Models\UjianPaket;
use App\Models\UjianSoalAngket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SoalAngketController extends Controller
{
    public function store(Request $request, UjianPaket $paket)
    {
        $data = $request->validate([
            'pertanyaan'  => 'required|string',
            'gambar'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'bobot_nilai' => 'required|in:4,5',
            'sifat'       => 'required|in:positif,negatif',
        ]);

        $pathGambar = null;
        if ($request->hasFile('gambar')) {
            $pathGambar = $request->file('gambar')->store('cbt/soal_angket', 'public');
        }

        $nextUrutan = ($paket->soalsAngket()->max('urutan') ?? 0) + 1;

        $paket->soalsAngket()->create([
            'pertanyaan'  => $data['pertanyaan'],
            'gambar'      => $pathGambar,
            'bobot_nilai' => $data['bobot_nilai'],
            'sifat'       => $data['sifat'],
            'urutan'      => $nextUrutan,
        ]);

        // Sinkronkan skala paket dengan soal yang baru dibuat
        if ((int) $paket->skala_angket !== (int) $data['bobot_nilai']) {
            $paket->update(['skala_angket' => $data['bobot_nilai']]);
        }

        return back()->with('success', "Pernyataan Angket nomor {$nextUrutan} berhasil ditambahkan.");
    }

    public function update(Request $request, UjianSoalAngket $soal)
    {
        $data = $request->validate([
            'pertanyaan'   => 'required|string',
            'gambar'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar' => 'nullable|boolean',
            'bobot_nilai'  => 'required|in:4,5',
            'sifat'        => 'required|in:positif,negatif',
        ]);

        if ($request->boolean('hapus_gambar') && $soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);
            $soal->gambar = null;
        }

        if ($request->hasFile('gambar')) {
            if ($soal->gambar) {
                Storage::disk('public')->delete($soal->gambar);
            }
            $soal->gambar = $request->file('gambar')->store('cbt/soal_angket', 'public');
        }

        $soal->update([
            'pertanyaan'  => $data['pertanyaan'],
            'gambar'      => $soal->gambar,
            'bobot_nilai' => $data['bobot_nilai'],
            'sifat'       => $data['sifat'],
        ]);

        // Sinkronkan skala paket dengan soal yang baru saja di-update
        $soal->paket()->update(['skala_angket' => $data['bobot_nilai']]);

        return back()->with('success', 'Pernyataan Angket berhasil diperbarui.');
    }

    public function destroy(UjianSoalAngket $soal)
    {
        if ($soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);
        }
        $soal->delete();

        return back()->with('success', 'Pernyataan Angket berhasil dihapus.');
    }

    public function updateSkalaGlobal(Request $request, UjianPaket $paket)
    {
        $data = $request->validate([
            'bobot_nilai' => 'required|in:4,5',
        ]);

        // 1. Simpan skala default di level paket (permanen, walau soal kosong)
        $paket->update(['skala_angket' => $data['bobot_nilai']]);

        // 2. Sinkronkan ke semua soal yang sudah ada
        $paket->soalsAngket()->update([
            'bobot_nilai' => $data['bobot_nilai'],
        ]);

        return back()->with('success', 'Skala penilaian berhasil diseragamkan untuk semua butir soal.');
    }
}