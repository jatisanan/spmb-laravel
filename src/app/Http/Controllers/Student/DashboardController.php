<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\BerkasPendaftaran;
use App\Models\Pengumuman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $pendaftaran = $user->pendaftaran()
            ->with([
                'jenjang',
                'gelombang.gelombangPakets.paket',
                'pembayaran',
                'berkas',
                'ujianPakets',
                'ujianSesis',
            ])
            ->first();

        if ($pendaftaran) {
            $metode = $pendaftaran->metode_ujian;

            // Tentukan metode otomatis hanya jika belum pernah diset (null/kosong)
            if (blank($metode)) {
                $paketIds = $pendaftaran->ujianPakets->pluck('id');
                if ($paketIds->isEmpty() && $pendaftaran->gelombang) {
                    $paketIds = $pendaftaran->gelombang->gelombangPakets->pluck('ujian_paket_id')->filter();
                }

                $metode = ($paketIds->isNotEmpty() || !empty($pendaftaran->paket_ujian_id))
                    ? 'cbt_internal'
                    : 'link_eksternal';

                $pendaftaran->update(['metode_ujian' => $metode]);
                $pendaftaran->refresh();
            }

            // Sinkronisasi status selesai hanya untuk peserta CBT Internal
            if ($metode === 'cbt_internal') {
                $paketIds = $pendaftaran->ujianPakets->pluck('id');
                if ($paketIds->isEmpty() && $pendaftaran->gelombang) {
                    $paketIds = $pendaftaran->gelombang->gelombangPakets->pluck('ujian_paket_id')->filter();
                }

                $totalPaket = $paketIds->unique()->count();
                $totalSelesai = $totalPaket > 0
                    ? $pendaftaran->ujianSesis
                        ->whereIn('ujian_paket_id', $paketIds->unique())
                        ->where('status', 'selesai')
                        ->count()
                    : 0;

                if ($totalPaket > 0 && $totalSelesai >= $totalPaket && $pendaftaran->status_ujian !== 'Sudah Ujian') {
                    $avgSkor = $pendaftaran->ujianSesis
                        ->whereIn('ujian_paket_id', $paketIds->unique())
                        ->where('status', 'selesai')
                        ->avg('skor_akhir');

                    $nilaiFormatted = $avgSkor !== null
                        ? (fmod((float) $avgSkor, 1) == 0.0
                            ? (string) (int) $avgSkor
                            : number_format((float) $avgSkor, 2, '.', ''))
                        : $pendaftaran->nilai_ujian;

                    $pendaftaran->update([
                        'status_ujian' => 'Sudah Ujian',
                        'nilai_ujian'  => $nilaiFormatted,
                    ]);
                    $pendaftaran->refresh();
                }
            }
        }

        $pengumuman = Pengumuman::published()
            ->whereIn('target', ['semua', 'student'])
            ->latest('published_at')
            ->take(5)
            ->get();

        return view('student.dashboard', compact('user', 'pendaftaran', 'pengumuman'));
    }

    /**
     * Return HTML partial card ujian (untuk auto-refresh via AJAX).
     */
    public function cardUjian()
    {
        $pendaftaran = auth()->user()->pendaftaran()
            ->with(['ujianSesis', 'gelombang', 'jenjang'])
            ->first();

        if (! $pendaftaran) {
            return response('', 204);
        }

        if (! in_array($pendaftaran->status_ujian, ['Terjadwal', 'Ujian Dibuka', 'Sudah Ujian'], true)) {
            return response('', 204);
        }

        return view('student.partials.card-ujian-section', compact('pendaftaran'));
    }

    /**
     * Konfirmasi selesai mengerjakan ujian link eksternal oleh siswa.
     */
    public function selesaiUjianEksternal(): RedirectResponse
    {
        $pendaftaran = auth()->user()->pendaftaran()->first();

        if (! $pendaftaran) {
            return redirect()->route('student.dashboard')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        if (($pendaftaran->metode_ujian ?? 'cbt_internal') !== 'link_eksternal') {
            return redirect()->route('student.dashboard')->with('error', 'Metode ujian Anda bukan Link Eksternal.');
        }

        if (! in_array($pendaftaran->status_ujian, ['Ujian Dibuka', 'Sudah Ujian'], true)) {
            return redirect()->route('student.dashboard')->with('error', 'Ujian belum dibuka oleh panitia.');
        }

        $pendaftaran->update([
            'status_ujian' => 'Sudah Ujian',
        ]);

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Konfirmasi selesai ujian eksternal berhasil dicatat. Nilai akan diinputkan oleh panitia.');
    }

    /**
     * Upload / ganti foto siswa (untuk siswa lama yang belum punya foto).
     */
    public function uploadFoto(Request $request)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'foto.required' => 'Foto siswa wajib dipilih.',
            'foto.image'    => 'File harus berupa gambar.',
            'foto.mimes'    => 'Foto harus berformat JPG, JPEG, atau PNG.',
            'foto.max'      => 'Ukuran foto maksimal 2MB.',
        ]);

        $pendaftaran = auth()->user()->pendaftaran()->first();

        if (!$pendaftaran) {
            return back()->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        $file = $request->file('foto');
        $path = $file->store('foto-siswa', 'public');

        $berkasLama = $pendaftaran->berkas()->where('jenis', 'foto')->first();

        if ($berkasLama) {
            if (Storage::disk('public')->exists($berkasLama->file_path)) {
                Storage::disk('public')->delete($berkasLama->file_path);
            }
            $berkasLama->update([
                'file_path' => $path,
                'nama_asli' => $file->getClientOriginalName(),
                'verified'  => false,
            ]);
        } else {
            BerkasPendaftaran::create([
                'pendaftaran_id' => $pendaftaran->id,
                'jenis'          => 'foto',
                'file_path'      => $path,
                'nama_asli'      => $file->getClientOriginalName(),
                'verified'       => false,
            ]);
        }

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Foto siswa berhasil diupload.');
    }
}