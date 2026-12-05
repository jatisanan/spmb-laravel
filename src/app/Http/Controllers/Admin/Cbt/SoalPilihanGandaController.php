<?php

namespace App\Http\Controllers\Admin\Cbt;

use App\Http\Controllers\Controller;
use App\Models\UjianPaket;
use App\Models\UjianSoal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SoalPilihanGandaController extends Controller
{
    public function store(Request $request, UjianPaket $paket)
    {
        $isSma = $paket->isSma();
        $allowedKunci = $isSma ? 'A,B,C,D,E' : 'A,B,C,D';

        $rules = [
            'pertanyaan'    => 'required|string',
            'gambar'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'opsi_a'        => 'required_without:gambar_opsi_a|nullable|string',
            'gambar_opsi_a' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'opsi_b'        => 'required_without:gambar_opsi_b|nullable|string',
            'gambar_opsi_b' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'opsi_c'        => 'required_without:gambar_opsi_c|nullable|string',
            'gambar_opsi_c' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'opsi_d'        => 'required_without:gambar_opsi_d|nullable|string',
            'gambar_opsi_d' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'opsi_e'        => $isSma ? 'required_without:gambar_opsi_e|nullable|string' : 'nullable|string',
            'gambar_opsi_e' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'kunci_jawaban' => "required|in:{$allowedKunci}",
            'bobot_nilai'   => 'nullable|integer|min:1|max:100',
        ];

        $data = $request->validate($rules);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('cbt/soal', 'public');
        }

        foreach (['a', 'b', 'c', 'd', 'e'] as $huruf) {
            $fieldGambar = "gambar_opsi_{$huruf}";
            if ($request->hasFile($fieldGambar)) {
                $data[$fieldGambar] = $request->file($fieldGambar)->store('cbt/opsi', 'public');
            }
        }

        $nextUrutan = ($paket->soals()->max('urutan') ?? 0) + 1;

        $paket->soals()->create([
            'pertanyaan'    => $data['pertanyaan'],
            'gambar'        => $data['gambar'] ?? null,
            'opsi_a'        => $data['opsi_a'] ?? null,
            'gambar_opsi_a' => $data['gambar_opsi_a'] ?? null,
            'opsi_b'        => $data['opsi_b'] ?? null,
            'gambar_opsi_b' => $data['gambar_opsi_b'] ?? null,
            'opsi_c'        => $data['opsi_c'] ?? null,
            'gambar_opsi_c' => $data['gambar_opsi_c'] ?? null,
            'opsi_d'        => $data['opsi_d'] ?? null,
            'gambar_opsi_d' => $data['gambar_opsi_d'] ?? null,
            'opsi_e'        => $isSma ? ($data['opsi_e'] ?? null) : null,
            'gambar_opsi_e' => $isSma ? ($data['gambar_opsi_e'] ?? null) : null,
            'kunci_jawaban' => strtoupper($data['kunci_jawaban']),
            'bobot_nilai'   => $data['bobot_nilai'] ?? 1,
            'urutan'        => $nextUrutan,
        ]);

        return back()->with('success', "Soal Pilihan Ganda nomor {$nextUrutan} berhasil ditambahkan.");
    }

    public function update(Request $request, UjianSoal $soal)
    {
        $paket = $soal->paket;
        $isSma = $paket->isSma();
        $allowedKunci = $isSma ? 'A,B,C,D,E' : 'A,B,C,D';

        $data = $request->validate([
            'pertanyaan'          => 'required|string',
            'gambar'              => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar'        => 'nullable|boolean',
            'opsi_a'              => 'nullable|string',
            'gambar_opsi_a'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar_opsi_a' => 'nullable|boolean',
            'opsi_b'              => 'nullable|string',
            'gambar_opsi_b'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar_opsi_b' => 'nullable|boolean',
            'opsi_c'              => 'nullable|string',
            'gambar_opsi_c'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar_opsi_c' => 'nullable|boolean',
            'opsi_d'              => 'nullable|string',
            'gambar_opsi_d'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar_opsi_d' => 'nullable|boolean',
            'opsi_e'              => 'nullable|string',
            'gambar_opsi_e'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar_opsi_e' => 'nullable|boolean',
            'kunci_jawaban'       => "required|in:{$allowedKunci}",
            'bobot_nilai'         => 'nullable|integer|min:1|max:100',
        ]);

        if ($request->boolean('hapus_gambar') && $soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);
            $soal->gambar = null;
        }
        if ($request->hasFile('gambar')) {
            if ($soal->gambar) {
                Storage::disk('public')->delete($soal->gambar);
            }
            $soal->gambar = $request->file('gambar')->store('cbt/soal', 'public');
        }

        $hurufs = $isSma ? ['a', 'b', 'c', 'd', 'e'] : ['a', 'b', 'c', 'd'];
        foreach ($hurufs as $huruf) {
            $fieldGambar = "gambar_opsi_{$huruf}";
            $fieldHapus  = "hapus_gambar_opsi_{$huruf}";
            $fieldTeks   = "opsi_{$huruf}";

            if ($request->boolean($fieldHapus) && $soal->$fieldGambar) {
                Storage::disk('public')->delete($soal->$fieldGambar);
                $soal->$fieldGambar = null;
            }
            if ($request->hasFile($fieldGambar)) {
                if ($soal->$fieldGambar) {
                    Storage::disk('public')->delete($soal->$fieldGambar);
                }
                $soal->$fieldGambar = $request->file($fieldGambar)->store('cbt/opsi', 'public');
            }
        }

        $soal->update([
            'pertanyaan'    => $data['pertanyaan'],
            'gambar'        => $soal->gambar,
            'opsi_a'        => $data['opsi_a'] ?? null,
            'gambar_opsi_a' => $soal->gambar_opsi_a,
            'opsi_b'        => $data['opsi_b'] ?? null,
            'gambar_opsi_b' => $soal->gambar_opsi_b,
            'opsi_c'        => $data['opsi_c'] ?? null,
            'gambar_opsi_c' => $soal->gambar_opsi_c,
            'opsi_d'        => $data['opsi_d'] ?? null,
            'gambar_opsi_d' => $soal->gambar_opsi_d,
            'opsi_e'        => $isSma ? ($data['opsi_e'] ?? null) : null,
            'gambar_opsi_e' => $isSma ? $soal->gambar_opsi_e : null,
            'kunci_jawaban' => strtoupper($data['kunci_jawaban']),
            'bobot_nilai'   => $data['bobot_nilai'] ?? 1,
        ]);

        return back()->with('success', 'Soal Pilihan Ganda berhasil diperbarui.');
    }

    public function destroy(UjianSoal $soal)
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

        return back()->with('success', 'Soal Pilihan Ganda berhasil dihapus.');
    }
}