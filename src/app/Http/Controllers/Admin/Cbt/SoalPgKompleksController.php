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

        // Kumpulkan teks opsi ke dalam array untuk disimpan ke kolom opsi_json
        $arrayOpsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $huruf) {
            $teksOpsi = $data["opsi_{$huruf}"] ?? null;
            $pathOpsiImg = null;
            
            if ($request->hasFile("gambar_opsi_{$huruf}")) {
                $pathOpsiImg = $request->file("gambar_opsi_{$huruf}")->store('cbt/opsi_kompleks', 'public');
            }

            // Hanya masukkan jika ada teks atau gambar pada opsi tersebut
            if ($teksOpsi || $pathOpsiImg) {
                $arrayOpsi[strtoupper($huruf)] = [
                    'teks'   => $teksOpsi,
                    'gambar' => $pathOpsiImg,
                ];
            }
        }

        $nextUrutan = ($paket->soalsPgKompleks()->max('urutan') ?? 0) + 1;

        $paket->soalsPgKompleks()->create([
            'pertanyaan'    => $data['pertanyaan'],
            'gambar'        => $pathGambar,
            'opsi_json'     => json_encode($arrayOpsi), // <-- Simpan array opsi ke kolom opsi_json
            'kunci_jawaban' => $data['kunci_jawaban'],
            'bobot_nilai'   => $data['bobot_nilai'] ?? 1,
            'urutan'        => $nextUrutan,
        ]);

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
            'gambar_opsi_a'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_opsi_b'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_opsi_c'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_opsi_d'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_opsi_e'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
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

        // Ambil opsi lama yang tersimpan dalam bentuk JSON (jika ada)
        $existingOpsi = is_array($soal->opsi_json) ? $soal->opsi_json : json_decode($soal->opsi_json, true) ?? [];

        // Susun ulang opsi baru ke dalam format JSON
        $arrayOpsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $huruf) {
            $hurufUpper = strtoupper($huruf);
            $teksOpsi = $data["opsi_{$huruf}"] ?? null;
            $pathOpsiImg = $existingOpsi[$hurufUpper]['gambar'] ?? null;

            if ($request->hasFile("gambar_opsi_{$huruf}")) {
                if ($pathOpsiImg) {
                    Storage::disk('public')->delete($pathOpsiImg);
                }
                $pathOpsiImg = $request->file("gambar_opsi_{$huruf}")->store('cbt/opsi_kompleks', 'public');
            }

            if ($teksOpsi || $pathOpsiImg) {
                $arrayOpsi[$hurufUpper] = [
                    'teks'   => $teksOpsi,
                    'gambar' => $pathOpsiImg,
                ];
            }
        }

        $soal->update([
            'pertanyaan'    => $data['pertanyaan'],
            'gambar'        => $soal->gambar,
            'opsi_json'     => json_encode($arrayOpsi), // <-- Simpan ke kolom opsi_json
            'kunci_jawaban' => $data['kunci_jawaban'],
            'bobot_nilai'   => $data['bobot_nilai'] ?? 1,
        ]);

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