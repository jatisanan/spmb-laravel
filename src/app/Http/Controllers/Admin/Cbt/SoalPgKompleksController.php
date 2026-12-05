<?php

namespace App\Http\Controllers\Admin\Cbt;

use App\Http\Controllers\Controller;
use App\Models\UjianPaket;
use App\Models\UjianSoalPgKompleks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SoalPgKompleksController extends Controller
{
    public function store(Request $request, UjianPaket $paket)
    {
        $data = $request->validate([
            'pertanyaan'      => 'required|string',
            'gambar'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'opsi_a'          => 'nullable|string',
            'opsi_b'          => 'nullable|string',
            'opsi_c'          => 'nullable|string',
            'opsi_d'          => 'nullable|string',
            'opsi_e'          => 'nullable|string',
            'gambar_opsi_a'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_opsi_b'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_opsi_c'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_opsi_d'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_opsi_e'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'kunci_jawaban'   => 'required|array|min:1',
            'bobot_nilai'     => 'nullable|integer|min:1|max:100',
        ]);

        $pathGambar = $request->hasFile('gambar') ? $request->file('gambar')->store('cbt/soal_kompleks', 'public') : null;

        $opsiData = [
            'pertanyaan'    => $data['pertanyaan'],
            'gambar'        => $pathGambar,
            'kunci_jawaban' => $data['kunci_jawaban'], 
            'bobot_nilai'   => $data['bobot_nilai'] ?? 1,
        ];

        foreach (['a', 'b', 'c', 'd', 'e'] as $huruf) {
            $opsiData["opsi_{$huruf}"] = $data["opsi_{$huruf}"] ?? null;
            if ($request->hasFile("gambar_opsi_{$huruf}")) {
                $opsiData["gambar_opsi_{$huruf}"] = $request->file("gambar_opsi_{$huruf}")->store('cbt/opsi_kompleks', 'public');
            }
        }

        $nextUrutan = ($paket->soalsPgKompleks()->max('urutan') ?? 0) + 1;
        $opsiData['urutan'] = $nextUrutan;

        $paket->soalsPgKompleks()->create($opsiData);

        return back()->with('success', "Soal PG Kompleks nomor {$nextUrutan} berhasil ditambahkan.");
    }

    public function update(Request $request, UjianSoalPgKompleks $soal)
    {
        $data = $request->validate([
            'pertanyaan'      => 'required|string',
            'gambar'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar'    => 'nullable|boolean',
            'opsi_a'          => 'nullable|string',
            'opsi_b'          => 'nullable|string',
            'opsi_c'          => 'nullable|string',
            'opsi_d'          => 'nullable|string',
            'opsi_e'          => 'nullable|string',
            'kunci_jawaban'   => 'required|array|min:1',
            'bobot_nilai'     => 'nullable|integer|min:1|max:100',
        ]);

        if ($request->boolean('hapus_gambar') && $soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);
            $soal->gambar = null;
        }
        if ($request->hasFile('gambar')) {
            if ($soal->gambar) {
                Storage::disk('public')->delete($soal->gambar);
            }
            $soal->gambar = $request->file('gambar')->store('cbt/soal_kompleks', 'public');
        }

        $soal->pertanyaan = $data['pertanyaan'];
        $soal->kunci_jawaban = $data['kunci_jawaban'];
        $soal->bobot_nilai = $data['bobot_nilai'] ?? 1;

        foreach (['a', 'b', 'c', 'd', 'e'] as $huruf) {
            $soal->{"opsi_{$huruf}"} = $data["opsi_{$huruf}"] ?? null;
        }

        $soal->save();

        return back()->with('success', 'Soal PG Kompleks berhasil diperbarui.');
    }

    public function destroy(UjianSoalPgKompleks $soal)
    {
        if ($soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);
        }
        foreach (['a', 'b', 'c', 'd', 'e'] as $huruf) {
            $col = "gambar_opsi_{$huruf}";
            if ($soal->$col) {
                Storage::disk('public')->delete($soal->$col);
            }
        }
        $soal->delete();

        return back()->with('success', 'Soal PG Kompleks berhasil dihapus.');
    }
}