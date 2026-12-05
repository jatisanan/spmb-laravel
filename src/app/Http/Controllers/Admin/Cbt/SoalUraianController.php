<?php

namespace App\Http\Controllers\Admin\Cbt;

use App\Http\Controllers\Controller;
use App\Models\UjianPaket;
use App\Models\UjianSoalUraian;
use Illuminate\Http\Request;

class SoalUraianController extends Controller
{
    public function index(UjianPaket $paket)
    {
        $paket->load('soalUraians');
        return view('admin.cbt.soal.uraian', compact('paket'));
    }

    public function store(Request $request, UjianPaket $paket)
    {
        $validated = $request->validate([
            'pertanyaan' => ['required', 'string'],
            'pedoman_penskoran' => ['nullable', 'string'],
            'bobot' => ['required', 'integer', 'min:1'],
        ]);

        $paket->soalUraians()->create($validated);

        return back()->with('success', 'Soal uraian berhasil ditambahkan.');
    }

    public function update(Request $request, UjianPaket $paket, UjianSoalUraian $soalUraian)
    {
        $validated = $request->validate([
            'pertanyaan' => ['required', 'string'],
            'pedoman_penskoran' => ['nullable', 'string'],
            'bobot' => ['required', 'integer', 'min:1'],
        ]);

        $soalUraian->update($validated);

        return back()->with('success', 'Soal uraian berhasil diperbarui.');
    }

    public function destroy(UjianPaket $paket, UjianSoalUraian $soalUraian)
    {
        $soalUraian->delete();

        return back()->with('success', 'Soal uraian berhasil dihapus.');
    }
}