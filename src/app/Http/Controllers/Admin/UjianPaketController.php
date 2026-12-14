<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jenjang;
use App\Models\UjianPaket;
use App\Models\UjianSoal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UjianPaketController extends Controller
{
    public function index()
    {
        $jenjangs = Jenjang::where('aktif', true)
            ->orderBy('urutan')
            ->with(['ujianPakets' => function ($q) {
                $q->withCount([
                        'soals',
                        'soalsPgKompleks',
                        'soalsBenarSalah',
                        'soalsAngket',
                        'soalUraians',
                        'soalsChecklist',
                    ])
                  ->orderByDesc('created_at');
            }])
            ->get();

        foreach ($jenjangs as $jenjang) {
            foreach ($jenjang->ujianPakets as $paket) {
                $paket->soals_count =
                    ($paket->soals_count ?? 0) +
                    ($paket->soals_pg_kompleks_count ?? 0) +
                    ($paket->soals_benar_salah_count ?? 0) +
                    ($paket->soals_angket_count ?? 0) +
                    ($paket->soal_uraians_count ?? 0) +
                    ($paket->soals_checklist_count ?? 0);
            }
        }

        return view('admin.cbt.index', compact('jenjangs'));
    }

    public function storePaket(Request $request)
    {
        Log::info('MENCOBA BUAT PAKET CBT:', $request->all());

        $data = $request->validate([
            'jenjang_id'     => 'required|exists:jenjangs,id',
            'judul'          => 'required|string|max:255',
            'kategori_ujian' => 'required|string',
            'deskripsi'      => 'nullable|string|max:1000',
            'durasi_menit'   => 'required|integer|min:5|max:300',
            'acak_soal'      => 'nullable|boolean',
            'acak_opsi'      => 'nullable|boolean',
        ]);

        $paket = UjianPaket::create([
            'jenjang_id'     => $data['jenjang_id'],
            'judul'          => $data['judul'],
            'kategori_ujian' => $data['kategori_ujian'],
            'deskripsi'      => $data['deskripsi'] ?? null,
            'durasi_menit'   => $data['durasi_menit'],
            'acak_soal'      => $request->boolean('acak_soal'),
            'acak_opsi'      => $request->boolean('acak_opsi'),
            'aktif'          => true,
        ]);

        if ($paket->kategori_ujian === 'uraian') {
            return redirect()->route('admin.cbt.soal.uraian.index', $paket)
                ->with('success', 'Paket ujian uraian berhasil dibuat. Silakan tambahkan butir soal.');
        }

        return redirect()->route('admin.cbt.soal.index', $paket)
            ->with('success', 'Paket ujian berhasil dibuat. Silakan tambahkan butir soal.');
    }

    /**
     * Update info dasar sekaligus pengaturan acak & status aktif paket
     */
    public function updatePaket(Request $request, UjianPaket $paket)
    {
        Log::info('MENCOBA UPDATE PAKET ID: ' . $paket->id, $request->all());

        $data = $request->validate([
            'judul'        => 'required|string|max:255',
            'deskripsi'    => 'nullable|string|max:1000',
            'durasi_menit' => 'required|integer|min:5|max:300',
            'acak_soal'    => 'nullable|boolean',
            'acak_opsi'    => 'nullable|boolean',
            'aktif'        => 'nullable|boolean',
        ]);

        $paket->update([
            'judul'        => $data['judul'],
            'deskripsi'    => $data['deskripsi'] ?? null,
            'durasi_menit' => $data['durasi_menit'],
            'acak_soal'    => $request->boolean('acak_soal'),
            'acak_opsi'    => $request->boolean('acak_opsi'),
            'aktif'        => $request->boolean('aktif'),
        ]);

        Log::info('PAKET BERHASIL DIUPDATE:', [
            'id'        => $paket->id,
            'acak_soal' => $paket->acak_soal,
            'acak_opsi' => $paket->acak_opsi,
            'aktif'     => $paket->aktif,
        ]);

        return back()->with('success', 'Pengaturan paket ujian berhasil diperbarui.');
    }

    public function showSoal(UjianPaket $paket)
    {
        $isSma = $paket->isSma();
        $opsiList = $paket->daftarOpsi();

        switch ($paket->kategori_ujian) {
            case 'pg_kompleks':
                $paket->load(['jenjang', 'soalsPgKompleks' => fn($q) => $q->orderBy('urutan')->orderBy('id')]);
                $paket->setRelation('soals', $paket->soalsPgKompleks);
                return view('admin.cbt.soal.pg_kompleks', compact('paket', 'isSma', 'opsiList'));

            case 'benar_salah':
                $paket->load(['jenjang', 'soalsBenarSalah' => fn($q) => $q->orderBy('urutan')->orderBy('id')]);
                $paket->setRelation('soals', $paket->soalsBenarSalah);
                return view('admin.cbt.soal.benar_salah', compact('paket', 'isSma'));

            case 'angket':
                $paket->load(['jenjang', 'soalsAngket' => fn($q) => $q->orderBy('urutan')->orderBy('id')]);
                $paket->setRelation('soals', $paket->soalsAngket);
                return view('admin.cbt.soal.angket', compact('paket', 'isSma'));

            case 'uraian':
                $paket->load(['jenjang', 'soalUraians' => fn($q) => $q->orderBy('urutan')->orderBy('id')]);
                $paket->setRelation('soals', $paket->soalUraians);
                return view('admin.cbt.soal.uraian', compact('paket', 'isSma'));

            case 'checklist':
                $paket->load(['jenjang', 'soalsChecklist' => fn($q) => $q->orderBy('urutan')->orderBy('id')]);
                $paket->setRelation('soals', $paket->soalsChecklist);
                return view('admin.cbt.soal.checklist', compact('paket', 'isSma'));

            case 'pilihan_ganda':
            default:
                $paket->load(['jenjang', 'soals' => fn($q) => $q->orderBy('urutan')->orderBy('id')]);
                return view('admin.cbt.soal.pilihan_ganda', compact('paket', 'isSma', 'opsiList'));
        }
    }

    public function togglePaket(UjianPaket $paket)
    {
        $paket->update(['aktif' => !$paket->aktif]);
        $status = $paket->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Paket ujian \"{$paket->judul}\" berhasil {$status}.");
    }

    public function destroyPaket(UjianPaket $paket)
    {
        $paketId = $paket->id;

        foreach ($paket->soals as $soal) {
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

        DB::statement('PRAGMA foreign_keys = OFF;');

        DB::table('gelombang_ujian_pakets')->where('ujian_paket_id', $paketId)->delete();
        DB::table('ujian_soals')->where('ujian_paket_id', $paketId)->delete();
        DB::table('ujian_pakets')->where('id', $paketId)->delete();

        DB::statement('PRAGMA foreign_keys = ON;');

        return redirect()
            ->route('admin.cbt.index')
            ->with('success', 'Paket ujian beserta seluruh soal dan tautannya telah berhasil dihapus.');
    }

    public function preview(UjianPaket $paket): \Illuminate\View\View
    {
        $paket->load([
            'jenjang',
            'soals',
            'soalsPgKompleks',
            'soalsBenarSalah',
            'soalsAngket',
            'soalUraians',
            'soalsChecklist',
        ]);

        $pendaftaran = new \App\Models\Pendaftaran([
            'nama_lengkap'      => 'PESERTA PREVIEW (ADMIN)',
            'nomor_pendaftaran' => 'PREVIEW-001',
        ]);
        $pendaftaran->setRelation('jenjang', $paket->jenjang);

        $items = collect();

        foreach ($paket->soals ?? collect() as $idx => $soal) {
            $items->push((object) [
                'id'              => $soal->id ?? ('pg-' . $idx),
                'nomor_urut'      => $soal->urutan ?? ($items->count() + 1),
                'jawaban_dipilih' => null,
                'jawaban_teks'    => '',
                'ragu_ragu'       => false,
                'urutan_opsi'     => ['A', 'B', 'C', 'D', 'E'],
                'soal'            => $soal,
                'snapshot_soal'   => [
                    'jenis'         => 'pilihan_ganda',
                    'pertanyaan'    => $soal->pertanyaan,
                    'gambar'        => $soal->gambar ?? null,
                    'opsi_a'        => $soal->opsi_a ?? null,
                    'opsi_b'        => $soal->opsi_b ?? null,
                    'opsi_c'        => $soal->opsi_c ?? null,
                    'opsi_d'        => $soal->opsi_d ?? null,
                    'opsi_e'        => $soal->opsi_e ?? null,
                    'kunci_jawaban' => $soal->kunci_jawaban ?? null,
                    'bobot_nilai'   => $soal->bobot_nilai ?? 1,
                ],
            ]);
        }

        foreach ($paket->soalsPgKompleks ?? collect() as $idx => $soal) {
            $rawOpsi = $soal->opsi_json ?? $soal->opsi ?? [];
            while (is_string($rawOpsi)) {
                $rawOpsi = json_decode($rawOpsi, true);
            }
            $items->push((object) [
                'id'              => $soal->id ?? ('pgk-' . $idx),
                'nomor_urut'      => $soal->urutan ?? ($items->count() + 1),
                'jawaban_dipilih' => [],
                'jawaban_teks'    => '',
                'ragu_ragu'       => false,
                'urutan_opsi'     => null,
                'soal'            => $soal,
                'snapshot_soal'   => [
                    'jenis'         => 'pg_kompleks',
                    'pertanyaan'    => $soal->pertanyaan,
                    'gambar'        => $soal->gambar ?? null,
                    'opsi'          => is_array($rawOpsi) ? $rawOpsi : [],
                    'kunci_jawaban' => $soal->kunci_jawaban ?? [],
                    'bobot_nilai'   => $soal->bobot_nilai ?? 1,
                ],
            ]);
        }

        foreach ($paket->soalsBenarSalah ?? collect() as $idx => $soal) {
            $teks = $soal->pernyataan ?? $soal->pertanyaan ?? '';
            $items->push((object) [
                'id'              => $soal->id ?? ('bs-' . $idx),
                'nomor_urut'      => $soal->urutan ?? ($items->count() + 1),
                'jawaban_dipilih' => [],
                'jawaban_teks'    => '',
                'ragu_ragu'       => false,
                'urutan_opsi'     => null,
                'soal'            => $soal,
                'snapshot_soal'   => [
                    'jenis'           => 'benar_salah',
                    'soal_id'         => $soal->id ?? null,
                    'pertanyaan'      => $teks,
                    'pernyataan'      => $teks,
                    'gambar'          => $soal->gambar ?? null,
                    'pernyataan_list' => [['teks' => $teks]],
                    'kunci_jawaban'   => $soal->kunci_jawaban ?? null,
                    'bobot_nilai'     => $soal->bobot_nilai ?? 1,
                ],
            ]);
        }

        foreach ($paket->soalsAngket ?? collect() as $idx => $soal) {
            $skala = in_array((int) ($soal->bobot_nilai ?? 5), [4, 5], true) ? (int) $soal->bobot_nilai : 5;
            $items->push((object) [
                'id'              => $soal->id ?? ('ang-' . $idx),
                'nomor_urut'      => $soal->urutan ?? ($items->count() + 1),
                'jawaban_dipilih' => null,
                'jawaban_teks'    => '',
                'ragu_ragu'       => false,
                'urutan_opsi'     => null,
                'soal'            => $soal,
                'snapshot_soal'   => [
                    'jenis'       => 'angket',
                    'pertanyaan'  => $soal->pernyataan ?? $soal->pertanyaan ?? '',
                    'gambar'      => $soal->gambar ?? null,
                    'skala'       => $skala,
                    'sifat'       => $soal->sifat ?? 'positif',
                    'bobot_nilai' => $skala,
                ],
            ]);
        }

        foreach ($paket->soalUraians ?? collect() as $idx => $soal) {
            $items->push((object) [
                'id'              => $soal->id ?? ('ura-' . $idx),
                'nomor_urut'      => $soal->urutan ?? ($items->count() + 1),
                'jawaban_dipilih' => null,
                'jawaban_teks'    => '',
                'ragu_ragu'       => false,
                'urutan_opsi'     => null,
                'soal'            => $soal,
                'snapshot_soal'   => [
                    'jenis'       => 'uraian',
                    'pertanyaan'  => $soal->pertanyaan,
                    'gambar'      => $soal->gambar ?? null,
                    'bobot_nilai' => $soal->bobot ?? $soal->bobot_nilai ?? 1,
                ],
            ]);
        }

        foreach ($paket->soalsChecklist ?? collect() as $idx => $soal) {
            $rawItems = $soal->items_json ?? [];
            while (is_string($rawItems)) {
                $rawItems = json_decode($rawItems, true);
            }
            $items->push((object) [
                'id'              => $soal->id ?? ('chk-' . $idx),
                'nomor_urut'      => $soal->urutan ?? ($items->count() + 1),
                'jawaban_dipilih' => [],
                'jawaban_teks'    => '',
                'ragu_ragu'       => false,
                'urutan_opsi'     => null,
                'soal'            => $soal,
                'snapshot_soal'   => [
                    'jenis'      => 'checklist',
                    'pertanyaan' => $soal->pertanyaan,
                    'gambar'     => $soal->gambar ?? null,
                    'items'      => is_array($rawItems) ? array_values($rawItems) : [],
                ],
            ]);
        }

        $jawabans = $items->sortBy('nomor_urut')->values()->map(function ($item, $idx) {
            $item->nomor_urut = $idx + 1;
            return $item;
        });

        $sisaDetik = ($paket->durasi_menit ?? 60) * 60;
        $isPreview = true;

        return view('student.cbt.ruang', compact(
            'paket',
            'pendaftaran',
            'jawabans',
            'sisaDetik',
            'isPreview'
        ));
    }
}