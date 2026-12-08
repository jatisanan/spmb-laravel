<?php

namespace App\Http\Controllers\Admin\Cbt;

use App\Http\Controllers\Controller;
use App\Models\UjianPaket;
use App\Models\UjianSoalChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SoalChecklistController extends Controller
{
    public function store(Request $request, UjianPaket $paket): RedirectResponse
    {
        $validated = $request->validate([
            'pertanyaan'  => ['required', 'string'],
            'gambar'      => ['nullable', 'image', 'max:2048'],
            'jumlah_item' => ['required', 'integer', 'min:1', 'max:20'],
            'items'       => ['required', 'array', 'min:1'],
            'items.*'     => ['nullable', 'string', 'max:500'],
        ]);

        $jumlah = (int) $validated['jumlah_item'];
        $rawItems = array_slice($validated['items'], 0, $jumlah);

        $itemsFormatted = [];
        foreach ($rawItems as $idx => $teks) {
            $bersih = trim((string) $teks);
            if ($bersih !== '') {
                $itemsFormatted[] = [
                    'kode'  => 'item_' . ($idx + 1),
                    'label' => $bersih,
                ];
            }
        }

        if (count($itemsFormatted) < 1) {
            return back()->withInput()->withErrors(['items' => 'Minimal isi 1 teks item ceklis.']);
        }

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $gambarPath = $request->file('gambar')->store('cbt/checklist', 'public');
        }

        $nextUrutan = ((int) $paket->soalsChecklist()->max('urutan')) + 1;

        UjianSoalChecklist::create([
            'ujian_paket_id' => $paket->id,
            'pertanyaan'     => $validated['pertanyaan'],
            'gambar'         => $gambarPath,
            'items_json'     => $itemsFormatted,
            'urutan'         => $nextUrutan,
        ]);

        return back()->with('success', 'Butir soal checklist berhasil ditambahkan.');
    }

    public function update(Request $request, UjianSoalChecklist $soal): RedirectResponse
    {
        $validated = $request->validate([
            'pertanyaan'   => ['required', 'string'],
            'gambar'       => ['nullable', 'image', 'max:2048'],
            'hapus_gambar' => ['nullable', 'boolean'],
            'jumlah_item'  => ['required', 'integer', 'min:1', 'max:20'],
            'items'        => ['required', 'array', 'min:1'],
            'items.*'      => ['nullable', 'string', 'max:500'],
        ]);

        $jumlah = (int) $validated['jumlah_item'];
        $rawItems = array_slice($validated['items'], 0, $jumlah);

        $itemsFormatted = [];
        foreach ($rawItems as $idx => $teks) {
            $bersih = trim((string) $teks);
            if ($bersih !== '') {
                $itemsFormatted[] = [
                    'kode'  => 'item_' . ($idx + 1),
                    'label' => $bersih,
                ];
            }
        }

        if (count($itemsFormatted) < 1) {
            return back()->withInput()->withErrors(['items' => 'Minimal isi 1 teks item ceklis.']);
        }

        $gambarPath = $soal->gambar;
        if ($request->boolean('hapus_gambar') && $gambarPath) {
            Storage::disk('public')->delete($gambarPath);
            $gambarPath = null;
        }
        if ($request->hasFile('gambar')) {
            if ($gambarPath) {
                Storage::disk('public')->delete($gambarPath);
            }
            $gambarPath = $request->file('gambar')->store('cbt/checklist', 'public');
        }

        $soal->update([
            'pertanyaan' => $validated['pertanyaan'],
            'gambar'     => $gambarPath,
            'items_json' => $itemsFormatted,
        ]);

        return back()->with('success', 'Butir soal checklist berhasil diperbarui.');
    }

    public function destroy(UjianSoalChecklist $soal): RedirectResponse
    {
        if ($soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);
        }
        $soal->delete();

        return back()->with('success', 'Butir soal checklist berhasil dihapus.');
    }
}