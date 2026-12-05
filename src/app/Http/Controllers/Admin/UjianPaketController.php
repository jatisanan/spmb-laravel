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
                // Muat count dari seluruh jenis relasi soal agar tidak 0
                $q->withCount(['soals', 'soalsPgKompleks', 'soalsBenarSalah', 'soalsAngket', 'soalUraians'])
                  ->orderByDesc('created_at');
            }])
            ->get();

        // Transformasi untuk menjumlahkan total seluruh jenis soal pada setiap paket
        foreach ($jenjangs as $jenjang) {
            foreach ($jenjang->ujianPakets as $paket) {
                $paket->soals_count = 
                    ($paket->soals_count ?? 0) + 
                    ($paket->soals_pg_kompleks_count ?? 0) + 
                    ($paket->soals_benar_salah_count ?? 0) + 
                    ($paket->soals_angket_count ?? 0) + 
                    ($paket->soal_uraians_count ?? 0);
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
            'kategori_ujian' => $data['kategori_ujian'], // Simpan kategori ujian dengan benar
            'deskripsi'      => $data['deskripsi'] ?? null,
            'durasi_menit'   => $data['durasi_menit'],
            'acak_soal'      => $request->has('acak_soal'),
            'acak_opsi'      => $request->has('acak_opsi'),
            'aktif'          => true, // Sesuaikan dengan kolom aktif/is_active di database Anda
        ]);

        // Cek kategori ujian untuk menentukan arah redirect halaman kelola soal
        if ($paket->kategori_ujian === 'uraian') {
            return redirect()->route('admin.cbt.soal.uraian.index', $paket)
                ->with('success', 'Paket ujian uraian berhasil dibuat. Silakan tambahkan butir soal.');
        }

        return redirect()->route('admin.cbt.soal.index', $paket)
            ->with('success', 'Paket ujian berhasil dibuat. Silakan tambahkan butir soal.');
    }

    public function updatePaket(Request $request, UjianPaket $paket)
    {
        Log::info('MENCOBA UPDATE PAKET ID: ' . $paket->id, $request->all());

        $data = $request->validate([
            'judul'          => 'required|string|max:255',
            'kategori_ujian' => 'required|string',
            'deskripsi'      => 'nullable|string|max:1000',
            'durasi_menit'   => 'required|integer|min:5|max:300',
            'acak_soal'      => 'nullable|boolean',
            'acak_opsi'      => 'nullable|boolean',
        ]);

        $paket->update([
            'judul'          => $data['judul'],
            'kategori_ujian' => $data['kategori_ujian'],
            'deskripsi'      => $data['deskripsi'] ?? null,
            'durasi_menit'   => $data['durasi_menit'],
            'acak_soal'      => $request->boolean('acak_soal'),
            'acak_opsi'      => $request->boolean('acak_opsi'),
        ]);

        Log::info('PAKET BERHASIL DIUPDATE. KATEGORI TERBARU:', ['id' => $paket->id, 'kategori' => $paket->kategori_ujian]);

        return back()->with('success', 'Pengaturan paket ujian berhasil diperbarui.');
    }

    public function showSoal(UjianPaket $paket)
    {
        Log::info('MENGAKSES KELOLA SOAL UNTUK PAKET:', ['id' => $paket->id, 'judul' => $paket->judul, 'kategori_ujian' => $paket->kategori_ujian]);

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

        // Hapus file gambar soal terkait jika ada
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

        // Matikan foreign key check di SQLite agar tidak mencari tabel gelombangs yang hilang
        DB::statement('PRAGMA foreign_keys = OFF;');

        // Hapus data terkait secara manual
        DB::table('gelombang_ujian_pakets')->where('ujian_paket_id', $paketId)->delete();
        DB::table('ujian_soals')->where('ujian_paket_id', $paketId)->delete();
        DB::table('ujian_pakets')->where('id', $paketId)->delete();

        // Nyalakan kembali foreign key check
        DB::statement('PRAGMA foreign_keys = ON;');

        return redirect()
            ->route('admin.cbt.index')
            ->with('success', 'Paket ujian beserta seluruh soal dan tautannya telah berhasil dihapus.');
    }

    public function preview(UjianPaket $paket): \Illuminate\View\View
    {
        $paket->load(['jenjang', 'soals']);
        $soals = $paket->soals;

        $pendaftaran = new \App\Models\Pendaftaran([
            'nama_lengkap'      => 'PESERTA PREVIEW (ADMIN)',
            'nomor_pendaftaran' => 'PREVIEW-001',
        ]);
        $pendaftaran->setRelation('jenjang', $paket->jenjang);

        $jawabans = $soals->map(function ($soal, $index) {
            return (object)[
                'id'              => 9999 + $index,
                'nomor_urut'      => $index + 1,
                'jawaban_dipilih' => null,
                'ragu_ragu'       => false,
                'urutan_opsi'     => ['A', 'B', 'C', 'D', 'E'],
                'soal'            => $soal,
            ];
        });

        $sisaDetik = $paket->durasi_menit * 60;

        return view('student.cbt.ruang', compact('pendaftaran', 'jawabans', 'sisaDetik'));
    }
}