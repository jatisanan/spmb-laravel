<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\UjianJawaban;
use App\Models\UjianSesi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CbtUjianController extends Controller
{
    private function getValidPendaftaran()
    {
        return auth()->user()->pendaftaran()
            ->with(['jenjang', 'ujianPaket.soals', 'ujianSesi'])
            ->first();
    }

    /**
     * Halaman konfirmasi / tata tertib sebelum mulai ujian CBT.
     */
    public function lobby(): View|RedirectResponse
    {
        $pendaftaran = $this->getValidPendaftaran();

        if (! $pendaftaran) {
            return redirect()->route('student.dashboard')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        if ($pendaftaran->status_ujian === 'Sudah Ujian') {
            return redirect()->route('student.dashboard')->with('success', 'Anda sudah menyelesaikan ujian.');
        }

        if ($pendaftaran->status_ujian !== 'Ujian Dibuka' || $pendaftaran->metode_ujian !== 'cbt_internal' || ! $pendaftaran->ujianPaket) {
            return redirect()->route('student.dashboard')->with('error', 'Sesi ujian CBT belum dibuka oleh panitia.');
        }

        $paket = $pendaftaran->ujianPaket;
        $sesi  = $pendaftaran->ujianSesi;

        if ($sesi && $sesi->status === 'sedang_ujian') {
            return redirect()->route('student.cbt.ruang');
        }

        return view('student.cbt.lobby', compact('pendaftaran', 'paket', 'sesi'));
    }

    /**
     * Memulai sesi ujian baru (mengacak urutan soal & opsi jika diaktifkan).
     */
    public function mulai(Request $request): RedirectResponse
    {
        $pendaftaran = $this->getValidPendaftaran();

        if (! $pendaftaran || $pendaftaran->status_ujian !== 'Ujian Dibuka' || $pendaftaran->metode_ujian !== 'cbt_internal' || ! $pendaftaran->ujianPaket) {
            return redirect()->route('student.dashboard')->with('error', 'Akses ujian tidak valid.');
        }

        $paket = $pendaftaran->ujianPaket;

        if ($paket->soals->isEmpty()) {
            return back()->with('error', 'Paket soal belum memiliki butir pertanyaan. Hubungi panitia.');
        }

        $sesi = UjianSesi::where('pendaftaran_id', $pendaftaran->id)->first();
        if ($sesi) {
            if ($sesi->status === 'selesai') {
                return redirect()->route('student.dashboard')->with('success', 'Ujian Anda sudah selesai.');
            }
            return redirect()->route('student.cbt.ruang');
        }

        $isSma = str_contains(strtolower($pendaftaran->jenjang->nama), 'sma');
        $opsiDasar = $isSma ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];

        $soals = $paket->acak_soal
            ? $paket->soals->shuffle()->values()
            : $paket->soals->sortBy('urutan')->values();

        DB::transaction(function () use ($pendaftaran, $paket, $soals, $opsiDasar) {
            $mulai = now();
            $selesaiSeharusnya = $mulai->copy()->addMinutes($paket->durasi_menit);

            // ── UPDATE 1: Menambahkan 'judul_paket_snapshot' ──
            $sesi = UjianSesi::create([
                'pendaftaran_id'           => $pendaftaran->id,
                'ujian_paket_id'           => $paket->id,
                'judul_paket_snapshot'     => $paket->judul, 
                'waktu_mulai'              => $mulai,
                'waktu_selesai_seharusnya' => $selesaiSeharusnya,
                'status'                   => 'sedang_ujian',
            ]);

            foreach ($soals as $index => $soal) {
                $urutanOpsi = $opsiDasar;
                if ($paket->acak_opsi) {
                    shuffle($urutanOpsi);
                }

                // ── UPDATE 2: Menambahkan 'snapshot_soal' ──
                UjianJawaban::create([
                    'ujian_sesi_id'   => $sesi->id,
                    'ujian_soal_id'   => $soal->id,
                    'snapshot_soal'   => [
                        'pertanyaan'    => $soal->pertanyaan,
                        'opsi_a'        => $soal->opsi_a,
                        'opsi_b'        => $soal->opsi_b,
                        'opsi_c'        => $soal->opsi_c,
                        'opsi_d'        => $soal->opsi_d,
                        'opsi_e'        => $soal->opsi_e,
                        'kunci_jawaban' => $soal->kunci_jawaban,
                        'bobot_nilai'   => $soal->bobot_nilai,
                    ],
                    'nomor_urut'      => $index + 1,
                    'urutan_opsi'     => $urutanOpsi,
                    'jawaban_dipilih' => null,
                    'ragu_ragu'       => false,
                ]);
            }
        });

        return redirect()->route('student.cbt.ruang');
    }

    /**
     * Ruang Pengerjaan Ujian CBT.
     */
    public function ruang(): View|RedirectResponse
    {
        $pendaftaran = $this->getValidPendaftaran();

        if (! $pendaftaran || $pendaftaran->status_ujian === 'Sudah Ujian') {
            return redirect()->route('student.dashboard');
        }

        $sesi = UjianSesi::with(['paket', 'jawabans.soal'])
            ->where('pendaftaran_id', $pendaftaran->id)
            ->first();

        if (! $sesi) {
            return redirect()->route('student.cbt.lobby');
        }

        if ($sesi->status === 'selesai') {
            return redirect()->route('student.dashboard');
        }

        if (now()->greaterThanOrEqualTo($sesi->waktu_selesai_seharusnya)) {
            $this->prosesSelesaiUjian($sesi, $pendaftaran);
            return redirect()->route('student.dashboard')
                ->with('success', 'Waktu ujian telah habis. Jawaban Anda otomatis dikumpulkan.');
        }

        $sisaDetik = max(0, now()->diffInSeconds($sesi->waktu_selesai_seharusnya, false));
        $jawabans  = $sesi->jawabans->sortBy('nomor_urut')->values();

        return view('student.cbt.ruang', compact('pendaftaran', 'sesi', 'jawabans', 'sisaDetik'));
    }

    /**
     * Auto-save jawaban & status ragu-ragu via AJAX.
     */
    public function simpanJawaban(Request $request): JsonResponse
    {
        $pendaftaran = $this->getValidPendaftaran();
        if (! $pendaftaran) {
            return response()->json(['success' => false, 'message' => 'Tidak terautentikasi'], 401);
        }

        $sesi = UjianSesi::where('pendaftaran_id', $pendaftaran->id)->first();
        if (! $sesi || $sesi->status === 'selesai') {
            return response()->json(['success' => false, 'expired' => true, 'message' => 'Sesi ujian sudah berakhir.'], 422);
        }

        if (now()->greaterThan($sesi->waktu_selesai_seharusnya->copy()->addSeconds(5))) {
            $this->prosesSelesaiUjian($sesi, $pendaftaran);
            return response()->json(['success' => false, 'expired' => true, 'message' => 'Waktu ujian habis.'], 422);
        }

        $validated = $request->validate([
            'jawaban_id'      => ['required', 'integer'],
            'jawaban_dipilih' => ['nullable', 'in:A,B,C,D,E'],
            'ragu_ragu'       => ['nullable', 'boolean'],
        ]);

        $jawaban = UjianJawaban::where('id', $validated['jawaban_id'])
            ->where('ujian_sesi_id', $sesi->id)
            ->firstOrFail();

        $updateData = [];
        if ($request->has('jawaban_dipilih')) {
            $updateData['jawaban_dipilih'] = $validated['jawaban_dipilih'];
        }
        if ($request->has('ragu_ragu')) {
            $updateData['ragu_ragu'] = (bool) $validated['ragu_ragu'];
        }

        $jawaban->update($updateData);

        return response()->json([
            'success'  => true,
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Submit final ujian & koreksi otomatis.
     */
    public function selesai(Request $request): RedirectResponse|JsonResponse
    {
        $pendaftaran = $this->getValidPendaftaran();
        if (! $pendaftaran) {
            return redirect()->route('student.dashboard');
        }

        $sesi = UjianSesi::with('jawabans.soal')
            ->where('pendaftaran_id', $pendaftaran->id)
            ->first();

        if ($sesi && $sesi->status !== 'selesai') {
            $this->prosesSelesaiUjian($sesi, $pendaftaran);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success'  => true,
                'redirect' => route('student.dashboard'),
            ]);
        }

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Alhamdulillah, ujian CBT Anda telah selesai dan berhasil dikumpulkan.');
    }

    /**
     * Mesin Koreksi Otomatis & Sinkronisasi ke Tabel Pendaftaran.
     */
    private function prosesSelesaiUjian(UjianSesi $sesi, $pendaftaran): void
    {
        DB::transaction(function () use ($sesi, $pendaftaran) {
            $sesi->loadMissing('jawabans.soal');

            $benar      = 0;
            $salah      = 0;
            $kosong     = 0;
            $totalBobot = 0;
            $bobotBenar = 0;

            foreach ($sesi->jawabans as $jwb) {
                $soal = $jwb->soal;
                if (! $soal) {
                    continue;
                }

                $bobot = max(1, (int) $soal->bobot_nilai);
                $totalBobot += $bobot;

                if (empty($jwb->jawaban_dipilih)) {
                    $kosong++;
                } elseif (strtoupper($jwb->jawaban_dipilih) === strtoupper($soal->kunci_jawaban)) {
                    $benar++;
                    $bobotBenar += $bobot;
                } else {
                    $salah++;
                }
            }

            $skorAkhir = $totalBobot > 0
                ? round(($bobotBenar / $totalBobot) * 100, 2)
                : 0;

            $sesi->update([
                'waktu_submit'  => now(),
                'status'        => 'selesai',
                'jumlah_benar'  => $benar,
                'jumlah_salah'  => $salah,
                'jumlah_kosong' => $kosong,
                'skor_akhir'    => $skorAkhir,
            ]);

            $nilaiFormatted = fmod($skorAkhir, 1) == 0
                ? (string) (int) $skorAkhir
                : number_format($skorAkhir, 2, '.', '');

            $pendaftaran->update([
                'status_ujian' => 'Sudah Ujian',
                'nilai_ujian'  => $nilaiFormatted,
            ]);
        });
    }
}