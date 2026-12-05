<?php

namespace App\Http\Controllers\Admin\Cbt;

use App\Http\Controllers\Controller;
use App\Models\UjianPaket;
use App\Models\UjianSoalBenarSalah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SoalBenarSalahController extends Controller
{
    public function store(Request $request, UjianPaket$paket)
    {
        $data =$request->validate([
            'pertanyaan'    => 'required|string',
            'gambar'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'kunci_jawaban' => 'required|in:B,S,BENAR,SALAH',
        ]);

        $pathGambar = null;
        if ($request->hasFile('gambar')) {
            $pathGambar =$request->file('gambar')->store('cbt/soal_bs', 'public');
        }

        // Konversi aman ke string BENAR atau SALAH
        $inputKunci = strtoupper(trim($data['kunci_jawaban']));
        $kunci = in_array($inputKunci, ['B', 'BENAR']) ? 'BENAR' : 'SALAH';

        $nextUrutan = ($paket->soalsBenarSalah()->max('urutan') ?? 0) + 1;

        $paket->soalsBenarSalah()->create([
            'pernyataan'    => $data['pertanyaan'],
            'gambar'        => $pathGambar,
            'kunci_jawaban' => $kunci,
            'bobot_nilai'   => 1,
            'urutan'        => $nextUrutan,
        ]);

        return back()->with('success', "Soal Benar/Salah nomor {$nextUrutan} berhasil ditambahkan.");
    }

    public function update(Request $request, UjianSoalBenarSalah$soal)
    {
        $data =$request->validate([
            'pertanyaan'    => 'required|string',
            'gambar'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar'  => 'nullable|boolean',
            'kunci_jawaban' => 'required|in:B,S,BENAR,SALAH',
        ]);

        if ($request->boolean('hapus_gambar') &&$soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);$soal->gambar = null;
        }
        if ($request->hasFile('gambar')) {
            if ($soal->gambar) {
                Storage::disk('public')->delete($soal->gambar);
            }
            $soal->gambar =$request->file('gambar')->store('cbt/soal_bs', 'public');
        }

        $inputKunci = strtoupper(trim($data['kunci_jawaban']));
        $kunci = in_array($inputKunci, ['B', 'BENAR']) ? 'BENAR' : 'SALAH';

        $soal->update([
            'pernyataan'    => $data['pertanyaan'],
            'gambar'        => $soal->gambar,
            'kunci_jawaban' => $kunci,
            'bobot_nilai'   => 1,
        ]);

        return back()->with('success', 'Soal Benar/Salah berhasil diperbarui.');
    }

    public function destroy(UjianSoalBenarSalah $soal)
    {
        if ($soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);
        }
        $soal->delete();

        return back()->with('success', 'Soal Benar/Salah berhasil dihapus.');
    }
}