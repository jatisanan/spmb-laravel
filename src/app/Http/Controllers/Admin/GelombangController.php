<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GelombangPendaftaran;
use App\Models\Jenjang;
use App\Models\UjianPaket; // <-- Tambahkan import UjianPaket
use Illuminate\Http\Request;

class GelombangController extends Controller
{
    // Jika Anda memiliki method index atau show untuk menampilkan detail gelombang:
    public function show(GelombangPendaftaran $gelombang)
    {
        // Muat relasi gelombangPakets beserta paketnya
        $gelombang->load(['jenjang', 'gelombangPakets.paket']);

        // Ambil semua paket ujian yang aktif sesuai jenjang gelombang ini (atau semua paket)
        $paketTersedia = UjianPaket::where('jenjang_id', $gelombang->jenjang_id)
            ->where('aktif', true)
            ->get();

        return view('admin.gelombang.show', compact('gelombang', 'paketTersedia'));
    }

    /**
     * Simpan gelombang baru.
     */
    public function store(Request $request, Jenjang $jenjang)
    {
        $validated = $request->validate([
            'nama'            => 'required|string|max:100',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'tanggal_ujian'   => 'nullable|date',
            'biaya'           => 'required|numeric|min:0',
            'catatan'         => 'nullable|string|max:500',
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',
        ]);

        $validated['jenjang_id'] = $jenjang->id;
        $validated['aktif']      = true;

        GelombangPendaftaran::create($validated);

        return back()->with('success', "Gelombang {$validated['nama']} berhasil ditambahkan.");
    }

    /**
     * Update gelombang (dari modal edit).
     */
    public function update(Request $request, GelombangPendaftaran $gelombang)
    {
        $validated = $request->validate([
            'nama'            => 'required|string|max:100',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'tanggal_ujian'   => 'nullable|date',
            'biaya'           => 'required|numeric|min:0',
            'catatan'         => 'nullable|string|max:500',
            'aktif'           => 'nullable|boolean',
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',
        ]);

        $validated['aktif'] = $request->boolean('aktif');

        if (empty($validated['catatan'])) {
            $validated['catatan'] = null;
        }

        if (empty($validated['tanggal_ujian'])) {
            $validated['tanggal_ujian'] = null;
        }

        $gelombang->update($validated);

        return back()->with('success', "Gelombang \"{$gelombang->nama}\" berhasil diupdate.");
    }

    /**
     * Hapus gelombang.
     */
    public function destroy(GelombangPendaftaran $gelombang)
    {
        if ($gelombang->pendaftarans()->exists()) {
            return back()->with('error', 'Tidak bisa hapus gelombang yang sudah memiliki pendaftar.');
        }

        $nama = $gelombang->nama;
        $gelombang->delete();

        return back()->with('success', "Gelombang {$nama} berhasil dihapus.");
    }

    /**
     * Toggle aktif / nonaktif.
     */
    public function toggle(GelombangPendaftaran $gelombang)
    {
        $gelombang->update(['aktif' => ! $gelombang->aktif]);

        return back()->with('success', "Status gelombang {$gelombang->nama} berhasil diubah.");
    }
}