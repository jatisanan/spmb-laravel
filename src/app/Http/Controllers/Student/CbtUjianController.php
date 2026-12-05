<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\GelombangUjianPaket;
use App\Models\UjianJawaban;
use App\Models\UjianPaket;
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
            ->with([
                'jenjang', 
                'gelombang.gelombangPakets.paket', 
                'ujianPakets.soals', 
                'ujianPakets.soalsPgKompleks', 
                'ujianPakets.soalsBenarSalah', 
                'ujianPakets.soalsAngket', 
                'ujianPakets.soalUraians',
                'ujianSesis'
            ])
            ->first();
    }

    /**
     * Halaman Lobby / Daftar Paket Ujian Bertahap
     */
    public function lobby(): View|RedirectResponse
    {
        $pendaftaran = $this->getValidPendaftaran();

        if (! $pendaftaran) {
            return redirect()->route('student.dashboard')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        $gelombang = $pendaftaran->gelombang;
        $paketUjians = $pendaftaran->ujianPakets()->with(['soals', 'soalsPgKompleks', 'soalsBenarSalah', 'soalsAngket', 'soalUraians'])->get();

        if ($paketUjians->isEmpty() && $gelombang) {
            $gelombangPakets = $gelombang->gelombangPakets()->with(['paket.soals', 'paket.soalsPgKompleks', 'paket.soalsBenarSalah', 'paket.soalsAngket', 'paket.soalUraians'])->get();
            $paketUjians = $gelombangPakets->pluck('paket');
        }

        if ($paketUjians->isEmpty()) {
            return redirect()->route('student.dashboard')->with('error', 'Belum ada paket ujian yang diatur untuk Anda.');
        }

        $daftarTahap = [];
        $tahapSebelumnyaSelesai = true;
        $tahapKe = 1;

        foreach ($paketUjians as $paket) {
            $sesi = $pendaftaran->ujianSesis->where('ujian_paket_id', $paket->id)->first();
            $status = 'terkunci';

            if ($sesi) {
                if ($sesi->status === 'selesai') {
                    $status = 'selesai';
                } elseif ($sesi->status === 'sedang_ujian') {
                    $status = 'sedang_ujian';
                    $tahapSebelumnyaSelesai = false; 
                }
            } elseif ($tahapSebelumnyaSelesai) {
                $status = 'tersedia';
            }

            $daftarTahap[] = [
                'tahap_ke' => $tahapKe++,
                'paket'    => $paket,
                'sesi'     => $sesi,
                'status'   => $status,
            ];

            if (! $sesi || $sesi->status !== 'selesai') {
                $tahapSebelumnyaSelesai = false;
            }
        }

        return view('student.cbt.lobby', compact('pendaftaran', 'gelombang', 'daftarTahap'));
    }

    /**
     * Memulai sesi ujian untuk paket tertentu
     */
    public function mulai(Request $request): RedirectResponse
    {
        $request->validate([
            'ujian_paket_id' => ['required', 'integer', 'exists:ujian_pakets,id'],
        ]);

        $pendaftaran = $this->getValidPendaftaran();
        if (! $pendaftaran) {
            return redirect()->route('student.dashboard')->with('error', 'Akses ujian tidak valid.');
        }

        $paketId = $request->input('ujian_paket_id');
        $paket = UjianPaket::with(['soals', 'soalsPgKompleks', 'soalsBenarSalah', 'soalsAngket', 'soalUraians'])->find($paketId);

        if (! $paket) {
            return redirect()->route('student.cbt.lobby')->with('error', 'Data paket ujian tidak ditemukan.');
        }

        $sesi = $pendaftaran->ujianSesis->where('ujian_paket_id', $paket->id)->first();
        if ($sesi) {
            if ($sesi->status === 'selesai') {
                return redirect()->route('student.cbt.lobby')->with('error', 'Ujian untuk paket ini sudah selesai.');
            }
            return redirect()->route('student.cbt.ruang', ['sesi' => $sesi->id]);
        }

        $isSma = str_contains(strtolower($pendaftaran->jenjang->nama ?? ''), 'sma');
        $opsiDasar = $isSma ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];

        $semuaSoal = collect();

        // 1. Pilihan Ganda Standar
        foreach ($paket->soals as $soal) {
            $semuaSoal->push(['jenis' => 'pilihan_ganda', 'model' => $soal, 'urutan' => $soal->urutan ?? 0]);
        }
        // 2. PG Kompleks
        foreach ($paket->soalsPgKompleks as $soal) {
            $semuaSoal->push(['jenis' => 'pg_kompleks', 'model' => $soal, 'urutan' => $soal->urutan ?? 0]);
        }
        // 3. Benar Salah
        foreach ($paket->soalsBenarSalah as $soal) {
            $semuaSoal->push(['jenis' => 'benar_salah', 'model' => $soal, 'urutan' => $soal->urutan ?? 0]);
        }
        // 4. Angket / Kuesioner
        foreach ($paket->soalsAngket as $soal) {
            $semuaSoal->push(['jenis' => 'angket', 'model' => $soal, 'urutan' => $soal->urutan ?? 0]);
        }
        // 5. Uraian
        foreach ($paket->soalUraians as $soal) {
            $semuaSoal->push(['jenis' => 'uraian', 'model' => $soal, 'urutan' => $soal->urutan ?? 999]);
        }

        $soalsFinal = $paket->acak_soal
            ? $semuaSoal->shuffle()->values()
            : $semuaSoal->sortBy('urutan')->values();

        DB::transaction(function () use ($pendaftaran, $paket, $soalsFinal, $opsiDasar) {
            $mulai = now();
            $selesaiSeharusnya = $mulai->copy()->addMinutes($paket->durasi_menit);

            $sesi = UjianSesi::create([
                'pendaftaran_id'           => $pendaftaran->id,
                'ujian_paket_id'           => $paket->id,
                'judul_paket_snapshot'     => $paket->judul,
                'waktu_mulai'              => $mulai,
                'waktu_selesai_seharusnya' => $selesaiSeharusnya,
                'status'                   => 'sedang_ujian',
            ]);

            foreach ($soalsFinal as $index => $item) {
                $jenis = $item['jenis'];
                $model = $item['model'];

                $urutanOpsi = null;
                $snapshot = [];

                if ($jenis === 'pilihan_ganda') {
                    $urutanOpsi = $opsiDasar;
                    if ($paket->acak_opsi) {
                        shuffle($urutanOpsi);
                    }
                    $snapshot = [
                        'jenis'         => 'pilihan_ganda',
                        'pertanyaan'    => $model->pertanyaan,
                        'opsi_a'        => $model->opsi_a,
                        'opsi_b'        => $model->opsi_b,
                        'opsi_c'        => $model->opsi_c,
                        'opsi_d'        => $model->opsi_d,
                        'opsi_e'        => $model->opsi_e ?? null,
                        'kunci_jawaban' => $model->kunci_jawaban,
                        'bobot_nilai'   => $model->bobot_nilai ?? 1,
                    ];
                } elseif ($jenis === 'angket') {
                    $snapshot = [
                        'jenis'       => 'angket',
                        'pertanyaan'  => $model->pernyataan ?? $model->pertanyaan ?? '',
                        'skala'       => 5,
                        'bobot_nilai' => $model->bobot_nilai ?? 1,
                    ];
                } elseif ($jenis === 'benar_salah') {
                    $snapshot = [
                        'jenis'           => 'benar_salah',
                        'pertanyaan'      => $model->pertanyaan,
                        'pernyataan_list' => $model->pernyataan_list ?? [['teks' => $model->pertanyaan]],
                        'bobot_nilai'     => $model->bobot_nilai ?? 1,
                    ];
                } else {
                    // PG Kompleks & Uraian
                    $snapshot = [
                        'jenis'       => $jenis,
                        'pertanyaan'  => $model->pertanyaan,
                        'bobot_nilai' => $model->bobot_nilai ?? 1,
                        'opsi'        => $model->opsi ?? null,
                    ];
                }

                UjianJawaban::create([
                    'ujian_sesi_id'   => $sesi->id,
                    'ujian_soal_id'   => null,
                    'snapshot_soal'   => $snapshot,
                    'nomor_urut'      => $index + 1,
                    'urutan_opsi'     => $urutanOpsi,
                    'jawaban_dipilih' => null,
                    'jawaban_teks'    => null,
                    'ragu_ragu'       => false,
                ]);
            }
        });

        $sesiBaru = $pendaftaran->ujianSesis()->where('ujian_paket_id', $paket->id)->first();
        return redirect()->route('student.cbt.ruang', ['sesi' => $sesiBaru->id]);
    }

    /**
     * Ruang Pengerjaan Ujian CBT.
     */
    public function ruang(UjianSesi $sesi): View|RedirectResponse
    {
        $pendaftaran = auth()->user()->pendaftaran;
        
        if (! $pendaftaran || $sesi->pendaftaran_id !== $pendaftaran->id) {
            return redirect()->route('student.cbt.lobby')->with('error', 'Akses ruang ujian tidak sah.');
        }

        if ($sesi->status === 'selesai') {
            return redirect()->route('student.cbt.lobby')->with('error', 'Ujian pada sesi ini sudah selesai.');
        }

        $paket = $sesi->paket()->with(['soals', 'soalsPgKompleks', 'soalsBenarSalah', 'soalsAngket', 'soalUraians'])->first();

        if (! $paket) {
            return redirect()->route('student.cbt.lobby')->with('error', 'Paket ujian tidak ditemukan.');
        }

        $this->generateJawabanJikaBelumAda($sesi, $paket);

        $jawabans = $sesi->jawabans()->get();

        $waktuBerakhir = $sesi->waktu_selesai_seharusnya ?? $sesi->created_at->addMinutes($paket->durasi_menit);
        $sisaDetik = max(0, now()->diffInSeconds($waktuBerakhir, false));

        if ($sisaDetik === 0) {
            $this->prosesSelesaiUjian($sesi, $pendaftaran);
            return redirect()->route('student.cbt.lobby')->with('error', 'Waktu pengerjaan ujian telah habis.');
        }

        return view('student.cbt.ruang', compact('pendaftaran', 'sesi', 'paket', 'jawabans', 'sisaDetik'));
    }

    private function generateJawabanJikaBelumAda(UjianSesi $sesi, UjianPaket $paket)
    {
        if ($sesi->jawabans()->count() > 0) {
            return;
        }

        $urutan = 1;
        $semuaSoal = collect();

        foreach ($paket->soals as $s) {
            $semuaSoal->push(['model' => $s, 'jenis' => 'pilihan_ganda']);
        }
        foreach ($paket->soalsPgKompleks as $s) {
            $semuaSoal->push(['model' => $s, 'jenis' => 'pg_kompleks']);
        }
        foreach ($paket->soalsBenarSalah as $s) {
            $semuaSoal->push(['model' => $s, 'jenis' => 'benar_salah']);
        }
        foreach ($paket->soalsAngket as $s) {
            $semuaSoal->push(['model' => $s, 'jenis' => 'angket']);
        }
        foreach ($paket->soalUraians as $s) {
            $semuaSoal->push(['model' => $s, 'jenis' => 'uraian']);
        }

        if ($paket->acak_soal) {
            $semuaSoal = $semuaSoal->shuffle();
        }

        $isSma = str_contains(strtolower($sesi->pendaftaran?->jenjang?->nama ?? ''), 'sma');
        $opsiDasar = $isSma ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];

        foreach ($semuaSoal as $item) {
            $model = $item['model'];
            $jenis = $item['jenis'];

            $urutanOpsi = null;
            $snapshot = [];

            if ($jenis === 'pilihan_ganda') {
                $urutanOpsi = $opsiDasar;
                if ($paket->acak_opsi) {
                    shuffle($urutanOpsi);
                }
                $snapshot = [
                    'jenis'         => 'pilihan_ganda',
                    'pertanyaan'    => $model->pertanyaan,
                    'opsi_a'        => $model->opsi_a,
                    'opsi_b'        => $model->opsi_b,
                    'opsi_c'        => $model->opsi_c,
                    'opsi_d'        => $model->opsi_d,
                    'opsi_e'        => $model->opsi_e ?? null,
                    'kunci_jawaban' => $model->kunci_jawaban,
                    'bobot_nilai'   => $model->bobot_nilai ?? 1,
                ];
            } elseif ($jenis === 'angket') {
                $snapshot = [
                    'jenis'       => 'angket',
                    'pertanyaan'  => $model->pernyataan ?? $model->pertanyaan ?? '',
                    'skala'       => 5,
                    'bobot_nilai' => $model->bobot_nilai ?? 1,
                ];
            } elseif ($jenis === 'benar_salah') {
                $snapshot = [
                    'jenis'           => 'benar_salah',
                    'pertanyaan'      => $model->pertanyaan,
                    'pernyataan_list' => $model->pernyataan_list ?? [['teks' => $model->pertanyaan]],
                    'bobot_nilai'     => $model->bobot_nilai ?? 1,
                ];
            } else {
                $snapshot = [
                    'jenis'       => $jenis,
                    'pertanyaan'  => $model->pertanyaan,
                    'bobot_nilai' => $model->bobot_nilai ?? 1,
                ];
            }

            UjianJawaban::create([
                'ujian_sesi_id'   => $sesi->id,
                'ujian_soal_id'   => null,
                'snapshot_soal'   => $snapshot,
                'nomor_urut'      => $urutan++,
                'urutan_opsi'     => $urutanOpsi,
                'jawaban_dipilih' => null,
                'jawaban_teks'    => null,
                'ragu_ragu'       => false,
            ]);
        }
    }

    /**
     * Auto-save jawaban via AJAX.
     */
    public function simpanJawaban(Request $request): JsonResponse
    {
        $pendaftaran = $this->getValidPendaftaran();
        if (! $pendaftaran) {
            return response()->json(['success' => false, 'message' => 'Tidak terautentikasi'], 401);
        }

        $sesiId = $request->input('sesi_id');
        $sesi = UjianSesi::where('id', $sesiId)
            ->where('pendaftaran_id', $pendaftaran->id)
            ->first();

        if (! $sesi || $sesi->status === 'selesai') {
            return response()->json(['success' => false, 'expired' => true, 'message' => 'Sesi ujian sudah berakhir.'], 422);
        }

        if (now()->greaterThan($sesi->waktu_selesai_seharusnya->copy()->addSeconds(5))) {
            $this->prosesSelesaiUjian($sesi, $pendaftaran);
            return response()->json(['success' => false, 'expired' => true, 'message' => 'Waktu ujian habis.'], 422);
        }

        $validated = $request->validate([
            'jawaban_id'      => ['required', 'integer'],
            'jawaban_dipilih' => ['nullable', 'string'],
            'jawaban_teks'    => ['nullable', 'string'],
            'ragu_ragu'       => ['nullable', 'boolean'],
        ]);

        $jawaban = UjianJawaban::where('id', $validated['jawaban_id'])
            ->where('ujian_sesi_id', $sesi->id)
            ->firstOrFail();

        $updateData = [];
        if ($request->has('jawaban_dipilih')) {
            $updateData['jawaban_dipilih'] = $validated['jawaban_dipilih'];
        }
        if ($request->has('jawaban_teks')) {
            $updateData['jawaban_teks'] = $validated['jawaban_teks'];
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

        // Ambil sesi_id dari request JSON atau fallback ke sesi aktif pendaftaran
        $sesiId = $request->input('sesi_id');
        $sesi = UjianSesi::with('jawabans.soal')
            ->where('id', $sesiId)
            ->where('pendaftaran_id', $pendaftaran->id)
            ->first();

        if ($sesi && $sesi->status !== 'selesai') {
            $this->prosesSelesaiUjian($sesi, $pendaftaran);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success'  => true,
                'redirect' => route('student.cbt.lobby'),
            ]);
        }

        return redirect()
            ->route('student.cbt.lobby')
            ->with('success', 'Paket ujian berhasil diselesaikan.');
    }

    /**
     * Mesin Koreksi Otomatis.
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
                $snapshot = $jwb->snapshot_soal;
                $jenis = $snapshot['jenis'] ?? 'pilihan_ganda';
                $bobotSoal = $snapshot['bobot_nilai'] ?? 1;
                $bobot = max(1, (int) $bobotSoal);
                $totalBobot += $bobot;

                if ($jenis === 'uraian') {
                    $kosong++;
                    continue;
                }

                $kunci = $snapshot['kunci_jawaban'] ?? null;

                if (empty($jwb->jawaban_dipilih)) {
                    $kosong++;
                } elseif (strtoupper($jwb->jawaban_dipilih) === strtoupper($kunci)) {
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

            $totalPaketGelombang = GelombangUjianPaket::where('gelombang_id', $pendaftaran->gelombang_id)->count();
            $totalSesiSelesai = UjianSesi::where('pendaftaran_id', $pendaftaran->id)
                ->where('status', 'selesai')
                ->count();

            if ($totalPaketGelombang > 0 && $totalSesiSelesai >= $totalPaketGelombang) {
                $avgSkor = UjianSesi::where('pendaftaran_id', $pendaftaran->id)->avg('skor_akhir');
                $nilaiFormatted = fmod($avgSkor, 1) == 0
                    ? (string) (int) $avgSkor
                    : number_format($avgSkor, 2, '.', '');

                $pendaftaran->update([
                    'status_ujian' => 'Sudah Ujian',
                    'nilai_ujian'  => $nilaiFormatted,
                ]);
            }
        });
    }
}