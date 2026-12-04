<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jenjang;
use App\Models\UjianPaket;
use App\Models\UjianSoal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UjianPaketController extends Controller
{
    public function index()
    {
        $jenjangs = Jenjang::where('aktif', true)
            ->orderBy('urutan')
            ->with(['ujianPakets' => function ($q) {$q->withCount('soals')->orderByDesc('created_at');
            }])
            ->get();

        return view('admin.cbt.index', compact('jenjangs'));
    }

    public function storePaket(Request $request)
    {
        $data =$request->validate([
            'jenjang_id'   => 'required|exists:jenjangs,id',
            'judul'        => 'required|string|max:255',
            'deskripsi'    => 'nullable|string|max:1000',
            'durasi_menit' => 'required|integer|min:5|max:300',
            'acak_soal'    => 'nullable|boolean',
            'acak_opsi'    => 'nullable|boolean',
        ]);

        $paket = UjianPaket::create([
            'jenjang_id'   => $data['jenjang_id'],
            'judul'        => $data['judul'],
            'deskripsi'    => $data['deskripsi'] ?? null,
            'durasi_menit' => $data['durasi_menit'],
            'acak_soal'    => $request->boolean('acak_soal'),
            'acak_opsi'    => $request->boolean('acak_opsi'),
            'aktif'        => true,
        ]);

        return redirect()
            ->route('admin.cbt.soal.index', $paket)
            ->with('success', 'Paket ujian berhasil dibuat. Silakan tambahkan butir soal.');
    }

    public function updatePaket(Request $request, UjianPaket$paket)
    {
        $data =$request->validate([
            'judul'        => 'required|string|max:255',
            'deskripsi'    => 'nullable|string|max:1000',
            'durasi_menit' => 'required|integer|min:5|max:300',
            'acak_soal'    => 'nullable|boolean',
            'acak_opsi'    => 'nullable|boolean',
        ]);

        $paket->update([
            'judul'        => $data['judul'],
            'deskripsi'    => $data['deskripsi'] ?? null,
            'durasi_menit' => $data['durasi_menit'],
            'acak_soal'    => $request->boolean('acak_soal'),
            'acak_opsi'    => $request->boolean('acak_opsi'),
        ]);

        return back()->with('success', 'Pengaturan paket ujian berhasil diperbarui.');
    }

    public function togglePaket(UjianPaket $paket)
    {
        $paket->update(['aktif' => !$paket->aktif]);
        $status =$paket->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Paket ujian \"{$paket->judul}\" berhasil {$status}.");
    }

    public function destroyPaket(UjianPaket $paket)
    {
        foreach ($paket->soals as$soal) {
            $this->hapusSemuaGambarSoal($soal);
        }

        $paket->delete();

        return redirect()
            ->route('admin.cbt.index')
            ->with('success', 'Paket ujian beserta seluruh soalnya telah dihapus.');
    }

    // =========================================================================
    // MANAJEMEN BUTIR SOAL PER PAKET
    // =========================================================================

    public function showSoal(UjianPaket $paket)
    {
        $paket->load(['jenjang', 'soals']);
        $isSma =$paket->isSma();
        $opsiList =$paket->daftarOpsi();

        return view('admin.cbt.show', compact('paket', 'isSma', 'opsiList'));
    }

    public function storeSoal(Request $request, UjianPaket$paket)
    {
        $isSma =$paket->isSma();
        $allowedKunci =$isSma ? 'A,B,C,D,E' : 'A,B,C,D';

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

        $messages = [
            'opsi_a.required_without' => 'Pilihan A wajib diisi teks atau gambar.',
            'opsi_b.required_without' => 'Pilihan B wajib diisi teks atau gambar.',
            'opsi_c.required_without' => 'Pilihan C wajib diisi teks atau gambar.',
            'opsi_d.required_without' => 'Pilihan D wajib diisi teks atau gambar.',
            'opsi_e.required_without' => 'Pilihan E wajib diisi teks atau gambar.',
        ];

        $data =$request->validate($rules,$messages);

        if ($request->hasFile('gambar')) {
            $data['gambar'] =$request->file('gambar')->store('cbt/soal', 'public');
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
            'bobot_nilai'   => $data['bobot_nilai'] ?? 1, 'urutan'        =>$nextUrutan,
        ]);

        return back()->with('success', "Soal nomor {$nextUrutan} berhasil ditambahkan.");
    }

    public function updateSoal(Request $request, UjianSoal$soal)
    {
        $paket =$soal->paket;
        $isSma =$paket->isSma();
        $allowedKunci =$isSma ? 'A,B,C,D,E' : 'A,B,C,D';

        $data =$request->validate([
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

        // Update gambar utama soal
        if ($request->boolean('hapus_gambar') &&$soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);$soal->gambar = null;
        }
        if ($request->hasFile('gambar')) {
            if ($soal->gambar) {
                Storage::disk('public')->delete($soal->gambar);
            }
            $soal->gambar =$request->file('gambar')->store('cbt/soal', 'public');
        }

        // Update gambar per opsi A-E
        $hurufs =$isSma ? ['a', 'b', 'c', 'd', 'e'] : ['a', 'b', 'c', 'd'];
        foreach ($hurufs as$huruf) {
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

            // Pastikan opsi tidak kosong total (harus ada teks atau gambar)
            if (empty(trim((string) ($data[$fieldTeks] ?? ''))) && empty($soal->$fieldGambar)) {
                return back()
                    ->withInput()
                    ->withErrors([$fieldTeks => 'Pilihan ' . strtoupper($huruf) . ' wajib memiliki teks atau gambar.']);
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

        return back()->with('success', 'Butir soal berhasil diperbarui.');
    }

    public function destroySoal(UjianSoal $soal)
    {
        $this->hapusSemuaGambarSoal($soal);$soal->delete();

        return back()->with('success', 'Butir soal berhasil dihapus.');
    }

    private function hapusSemuaGambarSoal(UjianSoal $soal): void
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
    }
}