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
                'ujianPakets.soalsChecklist', // ✅ CHECKLIST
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

        // ✅ BARU: Guard metode ujian eksternal
        if (($pendaftaran->metode_ujian ?? 'cbt_internal') === 'link_eksternal') {
            return redirect()
                ->route('student.dashboard')
                ->with('error', 'Metode ujian Anda menggunakan Link Eksternal, silakan akses melalui portal ujian di dashboard.');
        }

        $gelombang = $pendaftaran->gelombang;
        $paketUjians = $pendaftaran->ujianPakets()->with(['soals', 'soalsPgKompleks', 'soalsBenarSalah', 'soalsAngket', 'soalUraians', 'soalsChecklist'])->get(); // ✅ CHECKLIST

        if ($paketUjians->isEmpty() && $gelombang) {
            $gelombangPakets = $gelombang->gelombangPakets()->with(['paket.soals', 'paket.soalsPgKompleks', 'paket.soalsBenarSalah', 'paket.soalsAngket', 'paket.soalUraians', 'paket.soalsChecklist'])->get(); // ✅ CHECKLIST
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
        $paket = UjianPaket::with(['soals', 'soalsPgKompleks', 'soalsBenarSalah', 'soalsAngket', 'soalUraians', 'soalsChecklist'])->find($paketId); // ✅ CHECKLIST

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

        foreach ($paket->soals as $soal) {
            $semuaSoal->push(['jenis' => 'pilihan_ganda', 'model' => $soal, 'urutan' => $soal->urutan ?? 0]);
        }
        foreach ($paket->soalsPgKompleks as $soal) {
            $semuaSoal->push(['jenis' => 'pg_kompleks', 'model' => $soal, 'urutan' => $soal->urutan ?? 0]);
        }
        foreach ($paket->soalsBenarSalah as $soal) {
            $semuaSoal->push(['jenis' => 'benar_salah', 'model' => $soal, 'urutan' => $soal->urutan ?? 0]);
        }
        foreach ($paket->soalsAngket as $soal) {
            $semuaSoal->push(['jenis' => 'angket', 'model' => $soal, 'urutan' => $soal->urutan ?? 0]);
        }
        foreach ($paket->soalUraians as $soal) {
            $semuaSoal->push(['jenis' => 'uraian', 'model' => $soal, 'urutan' => $soal->urutan ?? 999]);
        }
        // ✅ CHECKLIST
        foreach ($paket->soalsChecklist as $soal) {
            $semuaSoal->push(['jenis' => 'checklist', 'model' => $soal, 'urutan' => $soal->urutan ?? 0]);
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
                $snapshot = $this->buildSnapshot($item['jenis'], $item['model'], $paket, $opsiDasar);
                $urutanOpsi = null;

                if ($item['jenis'] === 'pilihan_ganda') {
                    $urutanOpsi = $opsiDasar;
                    if ($paket->acak_opsi) {
                        shuffle($urutanOpsi);
                    }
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

        $paket = $sesi->paket()->with(['soals', 'soalsPgKompleks', 'soalsBenarSalah', 'soalsAngket', 'soalUraians', 'soalsChecklist'])->first(); // ✅ CHECKLIST

        if (! $paket) {
            return redirect()->route('student.cbt.lobby')->with('error', 'Paket ujian tidak ditemukan.');
        }

        $this->generateJawabanJikaBelumAda($sesi, $paket);

        $jawabans = $sesi->jawabans()->orderBy('nomor_urut')->get();

        $waktuBerakhir = $sesi->waktu_selesai_seharusnya ?? $sesi->created_at->addMinutes($paket->durasi_menit);
        $sisaDetik = max(0, now()->diffInSeconds($waktuBerakhir, false));

        if ($sisaDetik === 0) {
            $this->prosesSelesaiUjian($sesi, $pendaftaran);
            return redirect()->route('student.cbt.lobby')->with('error', 'Waktu pengerjaan ujian telah habis.');
        }

        return view('student.cbt.ruang', compact('pendaftaran', 'sesi', 'paket', 'jawabans', 'sisaDetik'));
    }

    private function buildSnapshot(string $jenis, $model, UjianPaket $paket, array $opsiDasar): array
    {
        if ($jenis === 'pilihan_ganda') {
            return [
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
        }

        if ($jenis === 'pg_kompleks') {
            $rawOpsi = $model->opsi_json ?? $model->opsi ?? [];
            while (is_string($rawOpsi)) {
                $rawOpsi = json_decode($rawOpsi, true);
            }
            $decodedOpsi = is_array($rawOpsi) ? $rawOpsi : [];

            $kunciRaw = $model->kunci_jawaban ?? [];
            while (is_string($kunciRaw) && str_starts_with(trim($kunciRaw), '[')) {
                $kunciRaw = json_decode($kunciRaw, true);
            }
            $kunciArr = is_array($kunciRaw)
                ? $kunciRaw
                : array_filter(array_map('trim', explode(',', (string) $kunciRaw)));

            return [
                'jenis'         => 'pg_kompleks',
                'pertanyaan'    => $model->pertanyaan,
                'opsi'          => $decodedOpsi,
                'kunci_jawaban' => array_values($kunciArr),
                'bobot_nilai'   => $model->bobot_nilai ?? 1,
            ];
        }

        if ($jenis === 'benar_salah') {
            $teksPernyataan = $model->pernyataan ?? $model->pertanyaan ?? '';
            $rawList = $model->pernyataan_list ?? [['teks' => $teksPernyataan]];
            $normalizedList = collect(is_array($rawList) ? $rawList : [$rawList])
                ->map(function ($itemPernyataan) use ($teksPernyataan) {
                    if (is_array($itemPernyataan)) {
                        return ['teks' => (string) ($itemPernyataan['teks'] ?? $itemPernyataan['pernyataan'] ?? $teksPernyataan)];
                    }
                    if (is_object($itemPernyataan)) {
                        return ['teks' => (string) ($itemPernyataan->teks ?? $itemPernyataan->pernyataan ?? $teksPernyataan)];
                    }
                    return ['teks' => (string) ($itemPernyataan ?: $teksPernyataan)];
                })
                ->values()
                ->all();

            $kunciNorm = $this->normalizeBenarSalahValue($model->kunci_jawaban ?? null);

            return [
                'jenis'           => 'benar_salah',
                'soal_id'         => $model->id ?? null,
                'pernyataan'      => $teksPernyataan,
                'pertanyaan'      => $teksPernyataan,
                'pernyataan_list' => $normalizedList,
                'kunci_jawaban'   => $kunciNorm,
                'bobot_nilai'     => $model->bobot_nilai ?? 1,
            ];
        }

        if ($jenis === 'angket') {
            $skala = in_array((int) ($model->bobot_nilai ?? 5), [4, 5], true)
                ? (int) $model->bobot_nilai
                : 5;

            return [
                'jenis'       => 'angket',
                'pertanyaan'  => $model->pernyataan ?? $model->pertanyaan ?? '',
                'skala'       => $skala,
                'sifat'       => ($model->sifat ?? 'positif') === 'negatif' ? 'negatif' : 'positif',
                'bobot_nilai' => $skala,
            ];
        }

        // ✅ CHECKLIST
        if ($jenis === 'checklist') {
            $rawItems = $model->items_json ?? [];
            while (is_string($rawItems)) {
                $rawItems = json_decode($rawItems, true);
            }

            return [
                'jenis'      => 'checklist',
                'pertanyaan' => $model->pertanyaan,
                'gambar'     => $model->gambar ?? null,
                'items'      => is_array($rawItems) ? array_values($rawItems) : [],
            ];
        }

        // Uraian
        return [
            'jenis'       => 'uraian',
            'pertanyaan'  => $model->pertanyaan,
            'bobot_nilai' => $model->bobot ?? $model->bobot_nilai ?? 1,
        ];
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
        // ✅ CHECKLIST
        foreach ($paket->soalsChecklist as $s) {
            $semuaSoal->push(['model' => $s, 'jenis' => 'checklist']);
        }

        if ($paket->acak_soal) {
            $semuaSoal = $semuaSoal->shuffle();
        }

        $isSma = str_contains(strtolower($sesi->pendaftaran?->jenjang?->nama ?? ''), 'sma');
        $opsiDasar = $isSma ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];

        foreach ($semuaSoal as $item) {
            $jenis = $item['jenis'];
            $snapshot = $this->buildSnapshot($jenis, $item['model'], $paket, $opsiDasar);
            $urutanOpsi = null;

            if ($jenis === 'pilihan_ganda') {
                $urutanOpsi = $opsiDasar;
                if ($paket->acak_opsi) {
                    shuffle($urutanOpsi);
                }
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

        $batasWaktu = $sesi->waktu_selesai_seharusnya
            ? $sesi->waktu_selesai_seharusnya->copy()->addSeconds(5)
            : $sesi->created_at->addMinutes($sesi->paket?->durasi_menit ?? 60)->addSeconds(5);

        if (now()->greaterThan($batasWaktu)) {
            $this->prosesSelesaiUjian($sesi, $pendaftaran);
            return response()->json(['success' => false, 'expired' => true, 'message' => 'Waktu ujian habis.'], 422);
        }

        $validated = $request->validate([
            'jawaban_id'      => ['required', 'integer'],
            'jawaban_dipilih' => ['nullable', 'string'],
            'jawaban_teks'    => ['nullable', 'string', 'max:20000'],
            'ragu_ragu'       => ['nullable', 'boolean'],
        ]);

        $jawaban = UjianJawaban::where('id', $validated['jawaban_id'])
            ->where('ujian_sesi_id', $sesi->id)
            ->firstOrFail();

        $updateData = [];
        if ($request->exists('jawaban_dipilih')) {
            $updateData['jawaban_dipilih'] = $validated['jawaban_dipilih'] ?? null;
        }
        if ($request->exists('jawaban_teks')) {
            $updateData['jawaban_teks'] = $validated['jawaban_teks'] ?? '';
        }
        if ($request->exists('ragu_ragu')) {
            $updateData['ragu_ragu'] = (bool) $validated['ragu_ragu'];
        }

        if (! empty($updateData)) {
            $jawaban->update($updateData);
        }

        return response()->json([
            'success'      => true,
            'jawaban_id'   => $jawaban->id,
            'jawaban_teks' => $jawaban->jawaban_teks,
            'saved_at'     => now()->format('H:i:s'),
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

    private function normalizeBenarSalahValue($val): ?string
    {
        if ($val === null || is_array($val) || is_object($val)) {
            return null;
        }
        $str = strtoupper(trim((string) $val));
        if ($str === '') {
            return null;
        }
        if (in_array($str, ['B', 'BENAR', 'TRUE', '1'], true)) {
            return 'BENAR';
        }
        if (in_array($str, ['S', 'SALAH', 'FALSE', '0'], true)) {
            return 'SALAH';
        }
        return $str;
    }

    /**
     * Mesin Koreksi Otomatis sesuai jenis soal.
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
                $snapshot = $jwb->snapshot_soal ?? [];
                $jenis = $snapshot['jenis'] ?? 'pilihan_ganda';

                // ✅ CHECKLIST (rekap & grafik saja, tanpa skor benar/salah)
                if ($jenis === 'checklist') {
                    continue;
                }

                // 1. URAIAN (dinilai manual)
                if ($jenis === 'uraian') {
                    $bobotUraian = max(1, (int) ($snapshot['bobot_nilai'] ?? 1));
                    $totalBobot += $bobotUraian;
                    if (blank(trim((string) $jwb->jawaban_teks))) {
                        $kosong++;
                    }
                    continue;
                }

                // 2. ANGKET / SKALA LIKERT
                if ($jenis === 'angket') {
                    $skala = in_array((int) ($snapshot['skala'] ?? $snapshot['bobot_nilai'] ?? 5), [4, 5], true)
                        ? (int) ($snapshot['skala'] ?? $snapshot['bobot_nilai'] ?? 5)
                        : 5;
                    $sifat = ($snapshot['sifat'] ?? 'positif') === 'negatif' ? 'negatif' : 'positif';

                    $totalBobot += $skala;

                    $rawAngket = $jwb->jawaban_dipilih;
                    if ($rawAngket === null || trim((string) $rawAngket) === '') {
                        $kosong++;
                        continue;
                    }

                    $nilaiDipilih = (int) trim((string) $rawAngket);
                    if ($nilaiDipilih < 1 || $nilaiDipilih > $skala) {
                        $kosong++;
                        continue;
                    }

                    $skorLikert = $sifat === 'negatif'
                        ? ($skala + 1) - $nilaiDipilih
                        : $nilaiDipilih;

                    $bobotBenar += $skorLikert;
                    $benar++;
                    continue;
                }

                $bobot = max(1, (int) ($snapshot['bobot_nilai'] ?? 1));
                $totalBobot += $bobot;

                // 3. PG KOMPLEKS (dinilai per pilihan kunci benar: +1 poin per pilihan benar yang dipilih)
                if ($jenis === 'pg_kompleks') {
                    $rawJwb = $jwb->jawaban_dipilih;
                    if (is_array($rawJwb)) {
                        $dipilihArr = $rawJwb;
                    } elseif (is_string($rawJwb) && str_starts_with(trim($rawJwb), '[')) {
                        $dipilihArr = json_decode($rawJwb, true) ?? [];
                    } elseif (is_string($rawJwb) && trim($rawJwb) !== '') {
                        $dipilihArr = array_map('trim', explode(',', $rawJwb));
                    } else {
                        $dipilihArr = [];
                    }

                    $dipilihNorm = collect($dipilihArr)
                        ->map(fn ($v) => strtoupper(trim((string) $v)))
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    if (empty($dipilihNorm)) {
                        $kosong++;
                        continue;
                    }

                    $kunciRaw = $snapshot['kunci_jawaban'] ?? [];
                    if (is_array($kunciRaw)) {
                        $kunciArr = $kunciRaw;
                    } elseif (is_string($kunciRaw) && str_starts_with(trim($kunciRaw), '[')) {
                        $kunciArr = json_decode($kunciRaw, true) ?? [];
                    } else {
                        $kunciArr = array_filter(array_map('trim', explode(',', (string) $kunciRaw)));
                    }

                    $kunciNorm = collect($kunciArr)
                        ->map(fn ($v) => strtoupper(trim((string) $v)))
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    $jumlahCocok = count(array_intersect($dipilihNorm, $kunciNorm));

                    if ($jumlahCocok > 0) {
                        $bobotBenar += $jumlahCocok;
                        $benar += $jumlahCocok;
                    } else {
                        $salah++;
                    }
                    continue;
                }

                // 4. BENAR / SALAH
                if ($jenis === 'benar_salah') {
                    $rawBs = $jwb->jawaban_dipilih;
                    $firstVal = null;

                    if (is_array($rawBs)) {
                        $firstVal = reset($rawBs);
                    } elseif (is_string($rawBs) && trim($rawBs) !== '') {
                        $trimmed = trim($rawBs);
                        if (str_starts_with($trimmed, '[') || str_starts_with($trimmed, '{')) {
                            $decodedBs = json_decode($trimmed, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decodedBs)) {
                                $firstVal = reset($decodedBs);
                            } else {
                                $firstVal = $trimmed;
                            }
                        } else {
                            $firstVal = $trimmed;
                        }
                    }

                    $dipilihBs = $this->normalizeBenarSalahValue($firstVal);

                    $kunciRawBs = $snapshot['kunci_jawaban']
                        ?? ($jwb->soal?->kunci_jawaban ?? null);
                    if ($kunciRawBs === null && !empty($snapshot['soal_id'])) {
                        $kunciRawBs = DB::table('ujian_soals_benar_salah')
                            ->where('id', $snapshot['soal_id'])
                            ->value('kunci_jawaban');
                    }
                    $kunciBs = $this->normalizeBenarSalahValue($kunciRawBs);

                    if ($dipilihBs === null) {
                        $kosong++;
                    } elseif ($kunciBs !== null && $dipilihBs === $kunciBs) {
                        $benar++;
                        $bobotBenar += $bobot;
                    } else {
                        $salah++;
                    }
                    continue;
                }

                // 5. PILIHAN GANDA BIASA
                $kunci = $snapshot['kunci_jawaban'] ?? null;
                if (empty($jwb->jawaban_dipilih)) {
                    $kosong++;
                } elseif (strtoupper(trim((string) $jwb->jawaban_dipilih)) === strtoupper(trim((string) $kunci))) {
                    $benar++;
                    $bobotBenar += $bobot;
                } else {
                    $salah++;
                }
            }

            $skorAkhir = round($bobotBenar, 2);

            $sesi->update([
                'waktu_submit'  => now(),
                'status'        => 'selesai',
                'jumlah_benar'  => $benar,
                'jumlah_salah'  => $salah,
                'jumlah_kosong' => $kosong,
                'skor_akhir'    => $skorAkhir,
            ]);

            $paketIds = $pendaftaran->ujianPakets()->pluck('ujian_pakets.id');
            if ($paketIds->isEmpty() && $pendaftaran->gelombang_id) {
                $paketIds = GelombangUjianPaket::where('gelombang_id', $pendaftaran->gelombang_id)
                    ->pluck('ujian_paket_id')
                    ->filter();
            }

            $paketIds = $paketIds->unique()->values();
            $totalPaket = $paketIds->count();

            $totalSesiSelesai = $totalPaket > 0
                ? UjianSesi::where('pendaftaran_id', $pendaftaran->id)
                    ->whereIn('ujian_paket_id', $paketIds)
                    ->where('status', 'selesai')
                    ->count()
                : 0;

            if ($totalPaket > 0 && $totalSesiSelesai >= $totalPaket) {
                $avgSkor = UjianSesi::where('pendaftaran_id', $pendaftaran->id)
                    ->whereIn('ujian_paket_id', $paketIds)
                    ->where('status', 'selesai')
                    ->avg('skor_akhir');

                $nilaiFormatted = fmod((float) $avgSkor, 1) == 0.0
                    ? (string) (int) $avgSkor
                    : number_format((float) $avgSkor, 2, '.', '');

                $pendaftaran->update([
                    'status_ujian' => 'Sudah Ujian',
                    'nilai_ujian'  => $nilaiFormatted,
                ]);
            }
        });
    }
}