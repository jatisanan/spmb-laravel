<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jenjang;
use App\Models\Pendaftaran;
use App\Models\UjianPaket;
use App\Models\UjianSesi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UjianHasilController extends Controller
{
    public function index(Request $request): View
    {
        $jenjangs = Jenjang::where('aktif', true)->orderBy('urutan')->get();
        $pakets   = UjianPaket::with('jenjang')->orderBy('judul')->get();

        $query = Pendaftaran::with([
            'jenjang',
            'ujianPakets',
            'ujianSesis.paket',
            'ujianSesis.jawabans',
        ])
        // ⬇️ TAMBAHKAN BARIS INI ⬇️
        ->whereIn('status_ujian', ['Ujian Dibuka', 'Sudah Ujian']) 
        ->where(function ($q) {
            // Tarik data yang punya sesi ujian ATAU pakai link eksternal
            $q->whereHas('ujianSesis')
              ->orWhere('metode_ujian', 'link_eksternal');
        });

        if ($request->filled('metode_ujian') && in_array($request->metode_ujian, ['cbt_internal', 'link_eksternal'], true)) {
            if ($request->metode_ujian === 'cbt_internal') {
                $query->where('metode_ujian', 'cbt_internal');
            } else {
                $query->where('metode_ujian', 'link_eksternal');
            }
        }

        if ($request->filled('jenjang_id')) {
            $query->where('jenjang_id', $request->jenjang_id);
        }

        if ($request->filled('ujian_paket_id')) {
            $query->whereHas('ujianSesis', fn ($q) => $q->where('ujian_paket_id', $request->ujian_paket_id));
        }

        $status = $request->input('status', 'selesai');
        if ($status !== '') {
            if ($status === 'selesai') {
                $query->where(function ($q) {
                    // CBT: Punya sesi yang selesai
                    $q->whereHas('ujianSesis', fn ($s) => $s->where('status', 'selesai'))
                      // ATAU Eksternal: Statusnya benar-benar sudah ujian
                      ->orWhere(function ($ext) {
                          $ext->where('metode_ujian', 'link_eksternal')
                              ->where('status_ujian', 'Sudah Ujian');
                      });
                });
            } elseif ($status === 'sedang_ujian') {
                $query->where(function ($q) {
                    // CBT: Sedang mengerjakan
                    $q->whereHas('ujianSesis', fn ($s) => $s->where('status', 'sedang_ujian'))
                      // ATAU Eksternal: Baru dibuka
                      ->orWhere(function ($ext) {
                          $ext->where('metode_ujian', 'link_eksternal')
                              ->where('status_ujian', 'Ujian Dibuka');
                      });
                });
            }
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nomor_pendaftaran', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%");
            });
        }

        $pendaftars = $query->latest()->paginate(15)->withQueryString();

        $eksternalAktifQuery = Pendaftaran::where('metode_ujian', 'link_eksternal')
            ->whereIn('status_ujian', ['Ujian Dibuka', 'Sudah Ujian']);

        $eksternalSelesaiQuery = Pendaftaran::where('metode_ujian', 'link_eksternal')
            ->where('status_ujian', 'Sudah Ujian');

        $skorEksternalAngka = (clone $eksternalSelesaiQuery)
            ->whereNotNull('nilai_ujian')
            ->where('nilai_ujian', '!=', '')
            ->get()
            ->map(fn ($p) => is_numeric($p->nilai_ujian) ? (float) $p->nilai_ujian : null)
            ->filter(fn ($v) => $v !== null);

        $skorCbtSelesai = UjianSesi::where('status', 'selesai')
            ->pluck('skor_akhir')
            ->map(fn ($v) => (float) $v);

        $gabunganSkor = $skorCbtSelesai->concat($skorEksternalAngka);

        $stats = [
            'total_peserta' => Pendaftaran::has('ujianSesis')->count() + (clone $eksternalAktifQuery)->count(),
            'sedang_ujian'  => UjianSesi::where('status', 'sedang_ujian')->count()
                               + Pendaftaran::where('metode_ujian', 'link_eksternal')->where('status_ujian', 'Ujian Dibuka')->count(),
            'selesai'       => UjianSesi::where('status', 'selesai')->count()
                               + (clone $eksternalSelesaiQuery)->count(),
            'rata_rata'     => $gabunganSkor->count() > 0 ? round((float) $gabunganSkor->avg(), 1) : 0,
        ];

        return view('admin.cbt.hasil.index', compact('pendaftars', 'jenjangs', 'pakets', 'stats'));
    }

    public function show(Pendaftaran $pendaftaran): View
    {
        $pendaftaran->load([
            'jenjang',
            'ujianSesis' => function ($q) {
                $q->where('status', 'selesai')->orderBy('waktu_mulai');
            },
            'ujianSesis.paket',
            'ujianSesis.jawabans' => fn ($q) => $q->orderBy('nomor_urut')->with('soal'),
        ]);

        return view('admin.cbt.hasil.show', compact('pendaftaran'));
    }

    public function simpanNilaiEksternal(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $validated = $request->validate([
            'nilai_ujian'  => ['nullable', 'string', 'max:20'],
            'status_ujian' => ['required', 'in:Ujian Dibuka,Sudah Ujian'],
        ]);

        $nilaiBersih = isset($validated['nilai_ujian']) ? trim($validated['nilai_ujian']) : null;
        if ($nilaiBersih === '') {
            $nilaiBersih = null;
        }

        $pendaftaran->update([
            'nilai_ujian'  => $nilaiBersih,
            'status_ujian' => $validated['status_ujian'],
        ]);

        return back()->with('success', "Nilai ujian link eksternal milik {$pendaftaran->nama_lengkap} berhasil disimpan.");
    }

    public function simpanNilaiUraian(Request $request, UjianSesi $sesi): RedirectResponse
    {
        $sesi->load(['jawabans', 'pendaftaran']);

        $validated = $request->validate([
            'nilai'   => ['nullable', 'array'],
            'nilai.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $inputNilai = $validated['nilai'] ?? [];

        DB::transaction(function () use ($sesi, $inputNilai) {
            foreach ($sesi->jawabans as $jwb) {
                $snap = is_array($jwb->snapshot_soal) ? $jwb->snapshot_soal : [];
                if (($snap['jenis'] ?? null) !== 'uraian') {
                    continue;
                }

                $maxBobot = max(1, (float) ($snap['bobot_nilai'] ?? 1));
                if (array_key_exists($jwb->id, $inputNilai) && $inputNilai[$jwb->id] !== null && $inputNilai[$jwb->id] !== '') {
                    $skorUraian = min($maxBobot, max(0, (float) $inputNilai[$jwb->id]));
                    $snap['nilai_manual'] = round($skorUraian, 2);
                } else {
                    unset($snap['nilai_manual']);
                }

                $jwb->update(['snapshot_soal' => $snap]);
            }

            $sesi->refresh()->load('jawabans');

            $totalSkor = 0;
            $kosong = 0;

            foreach ($sesi->jawabans as $jwb) {
                $snap = is_array($jwb->snapshot_soal) ? $jwb->snapshot_soal : [];
                $jenis = $snap['jenis'] ?? 'pilihan_ganda';
                $bobot = max(1, (int) ($snap['bobot_nilai'] ?? 1));

                if ($jenis === 'uraian') {
                    if (isset($snap['nilai_manual']) && $snap['nilai_manual'] !== null && $snap['nilai_manual'] !== '') {
                        $totalSkor += (float) $snap['nilai_manual'];
                    } elseif (blank(trim((string) $jwb->jawaban_teks))) {
                        $kosong++;
                    }
                    continue;
                }

                if ($jenis === 'angket') {
                    $skala = in_array((int) ($snap['skala'] ?? $snap['bobot_nilai'] ?? 5), [4, 5], true)
                        ? (int) ($snap['skala'] ?? $snap['bobot_nilai'] ?? 5)
                        : 5;
                    $sifat = ($snap['sifat'] ?? 'positif') === 'negatif' ? 'negatif' : 'positif';
                    $raw = $jwb->jawaban_dipilih;
                    if ($raw === null || trim((string) $raw) === '') {
                        $kosong++;
                        continue;
                    }
                    $val = (int) trim((string) $raw);
                    if ($val < 1 || $val > $skala) {$kosong++;
                        continue;
                    }
                    $totalSkor += ($sifat === 'negatif') ? (($skala + 1) - $val) :$val;
                    continue;
                }

                if ($jenis === 'pg_kompleks') {
                    $rawJwb =$jwb->jawaban_dipilih;
                    $dipilihArr = is_array($rawJwb)
                        ? $rawJwb
                        : ((is_string($rawJwb) && str_starts_with(trim($rawJwb), '['))
                            ? (json_decode($rawJwb, true) ?? [])
                            : array_filter(array_map('trim', explode(',', (string) $rawJwb))));
                    $dipilihNorm = collect($dipilihArr)->map(fn ($v) => strtoupper(trim((string)$v)))->filter()->unique()->values()->all();

                    if (empty($dipilihNorm)) {$kosong++;
                        continue;
                    }

                    $kunciRaw =$snap['kunci_jawaban'] ?? [];
                    $kunciArr = is_array($kunciRaw)
                        ? $kunciRaw
                        : ((is_string($kunciRaw) && str_starts_with(trim($kunciRaw), '['))
                            ? (json_decode($kunciRaw, true) ?? [])
                            : array_filter(array_map('trim', explode(',', (string) $kunciRaw))));
                    $kunciNorm = collect($kunciArr)->map(fn ($v) => strtoupper(trim((string)$v)))->filter()->unique()->values()->all();

                    $cocok = count(array_intersect($dipilihNorm,$kunciNorm));
                    if ($cocok > 0) {
                        $totalSkor +=$cocok;
                    }
                    continue;
                }

                if ($jenis === 'benar_salah') {
                    $rawBs =$jwb->jawaban_dipilih;
                    if (is_array($rawBs)) {
                        $firstVal = reset($rawBs);
                    } elseif (is_string($rawBs) && trim($rawBs) !== '') {
                        $trimmed = trim($rawBs);
                        if (str_starts_with($trimmed, '[') || str_starts_with($trimmed, '{')) {
                            $decoded = json_decode($trimmed, true);
                            $firstVal = is_array($decoded) ? reset($decoded) :$trimmed;
                        } else {
                            $firstVal =$trimmed;
                        }
                    } else {
                        $firstVal = null;
                    }

                    $normVal = function ($v) {
                        if ($v === null || is_array($v) || is_object($v)) return null;
                        $s = strtoupper(trim((string)$v));
                        if (in_array($s, ['B', 'BENAR', 'TRUE', '1'], true)) return 'BENAR';
                        if (in_array($s, ['S', 'SALAH', 'FALSE', '0'], true)) return 'SALAH';
                        return $s !== '' ?$s : null;
                    };

                    $dip =$normVal($firstVal);$kun = $normVal($snap['kunci_jawaban'] ?? null);
                    if ($dip === null) {$kosong++;
                    } elseif ($kun !== null && $dip ===$kun) {
                        $totalSkor +=$bobot;
                    }
                    continue;
                }

                if (blank($jwb->jawaban_dipilih)) {$kosong++;
                } elseif (strtoupper(trim((string) $jwb->jawaban_dipilih)) === strtoupper(trim((string) ($snap['kunci_jawaban'] ?? '')))) {
                    $totalSkor +=$bobot;
                }
            }

            $sesi->update([
                'skor_akhir'    => round($totalSkor, 2),
                'jumlah_kosong' =>$kosong,
            ]);

            $pendaftaran =$sesi->pendaftaran;
            if ($pendaftaran &&$pendaftaran->status_ujian === 'Sudah Ujian') {
                $paketIds =$pendaftaran->ujianPakets()->pluck('ujian_pakets.id')->unique()->values();
                if ($paketIds->isNotEmpty()) {
                    $avgSkor = UjianSesi::where('pendaftaran_id',$pendaftaran->id)
                        ->whereIn('ujian_paket_id', $paketIds)
                        ->where('status', 'selesai')
                        ->avg('skor_akhir');

                    if ($avgSkor !== null) {
                        $nilaiFormatted = fmod((float)$avgSkor, 1) == 0.0
                            ? (string) (int) $avgSkor
                            : number_format((float) $avgSkor, 2, '.', '');
                        $pendaftaran->update(['nilai_ujian' =>$nilaiFormatted]);
                    }
                }
            }
        });

        return back()->with('success', 'Nilai uraian berhasil disimpan dan skor akhir sesi telah diperbarui.');
    }

    public function reset(UjianSesi $sesi): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'super_admin', 403, 'Hanya Super Admin yang berhak menghapus atau mereset hasil ujian CBT.');

        $pendaftaran =$sesi->pendaftaran;
        $nama =$pendaftaran?->nama_lengkap ?? 'Peserta';

        DB::transaction(function () use ($sesi,$pendaftaran) {
            $sesi->jawabans()->delete();$sesi->delete();

            if ($pendaftaran) {$pendaftaran->update([
                    'status_ujian'         => 'Ujian Dibuka',
                    'nilai_ujian'          => null,
                    'status_kelulusan'     => 'Menunggu Hasil',
                    'status_daftar_ulang'  => 'Belum Dibuka',
                    'tanggal_daftar_ulang' => null,
                    'link_daftar_ulang'    => null,
                ]);
            }
        });

        return redirect()
            ->route('admin.cbt.hasil.index')
            ->with('success', "Hasil ujian CBT milik {$nama} berhasil dihapus & di-reset. Santri dapat mengerjakan ulang ujian sekarang.");
    }

    public function resetEksternal(Pendaftaran $pendaftaran): RedirectResponse
    {
        abort_unless(in_array(strtolower(auth()->user()->role), ['super_admin', 'superadmin', 'super admin']), 403, 'Hanya Super Admin yang berhak menghapus hasil ujian.');

        $nama = $pendaftaran->nama_lengkap ?? 'Peserta';

        $pendaftaran->update([
            'status_ujian'         => 'Ujian Dibuka', // Kembalikan ke Ujian Dibuka
            'nilai_ujian'          => null,           // Kosongkan nilai manual
            'status_kelulusan'     => 'Menunggu Hasil',
            'status_daftar_ulang'  => 'Belum Dibuka',
            'tanggal_daftar_ulang' => null,
            'link_daftar_ulang'    => null,
        ]);

        return redirect()
            ->route('admin.cbt.hasil.index')
            ->with('success', "Nilai ujian eksternal milik {$nama} berhasil dihapus & di-reset.");
    }

    public function export(Request $request)
    {
        $query = UjianSesi::with([
            'pendaftaran.jenjang',
            'paket',
            'jawabans' => fn ($q) =>$q->orderBy('nomor_urut'),
        ]);

        if ($request->filled('jenjang_id')) {
            $query->whereHas('pendaftaran', fn ($q) => $q->where('jenjang_id',$request->jenjang_id));
        }
        if ($request->filled('ujian_paket_id')) {
            $query->where('ujian_paket_id',$request->ujian_paket_id);
        }
        if ($request->filled('status')) {
            $query->where('status',$request->status);
        }
        if ($request->filled('q')) {
            $search =$request->q;
            $query->whereHas('pendaftaran', function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nomor_pendaftaran', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%");
            });
        }

        $rows = $query->latest('waktu_mulai')->get();$filename = 'rekap-hasil-cbt-lengkap-' . date('Y-m-d') . '.csv';

        if (ob_get_level()) {
            ob_end_clean();
        }

        return response()->stream(function () use ($rows) {$out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID Sesi',
                'Nomor Pendaftaran',
                'Nama Lengkap',
                'NISN',
                'Jenjang',
                'Paket Soal',
                'Jenis Soal Paket',
                'Status Sesi',
                'Waktu Mulai',
                'Waktu Selesai',
                'Durasi Pengerjaan (Menit)',
                'Jumlah Soal',
                'Benar',
                'Salah',
                'Kosong',
                'Nilai Uraian Manual',
                'Skor Akhir',
                'Rincian Jawaban Per Nomor',
            ]);

            foreach ($rows as$r) {
                $jawabans =$r->jawabans ?? collect();
                $jenisList = [];$nilaiUraianManual = 0.0;
                $rincianItems = [];

                foreach ($jawabans as $jwb) {$snap = is_array($jwb->snapshot_soal) ?$jwb->snapshot_soal : [];
                    $jenis =$snap['jenis'] ?? 'pilihan_ganda';
                    $jenisList[] =$jenis;

                    if ($jenis === 'uraian') {
                        $nilaiManual = isset($snap['nilai_manual']) && $snap['nilai_manual'] !== '' &&$snap['nilai_manual'] !== null
                            ? (float) $snap['nilai_manual']
                            : null;

                        if ($nilaiManual !== null) {
                            $nilaiUraianManual +=$nilaiManual;
                        }

                        $teksJwb = trim((string) ($jwb->jawaban_teks ?? ''));
                        $rincianItems[] = sprintf(
                            'No.%s [Uraian]: %s (Nilai: %s)',
                            $jwb->nomor_urut,
                            $teksJwb !== '' ?$teksJwb : '-',
                            $nilaiManual !== null ? $nilaiManual : 'Belum dinilai'
                        );
                    } elseif ($jenis === 'pg_kompleks') {
                        $rawJwb =$jwb->jawaban_dipilih;
                        $dipArr = is_array($rawJwb)
                            ? $rawJwb
                            : ((is_string($rawJwb) && str_starts_with(trim($rawJwb), '['))
                                ? (json_decode($rawJwb, true) ?? [])
                                : array_filter(array_map('trim', explode(',', (string) $rawJwb))));
                        $kunciRaw =$snap['kunci_jawaban'] ?? [];
                        $kunciArr = is_array($kunciRaw)
                            ? $kunciRaw
                            : ((is_string($kunciRaw) && str_starts_with(trim($kunciRaw), '['))
                                ? (json_decode($kunciRaw, true) ?? [])
                                : array_filter(array_map('trim', explode(',', (string) $kunciRaw))));

                        $rincianItems[] = sprintf(
                            'No.%s [PG Kompleks]: Pilih=%s | Kunci=%s',
                            $jwb->nomor_urut,
                            !empty($dipArr) ? implode(',', $dipArr) : '-',
                            !empty($kunciArr) ? implode(',', $kunciArr) : '-'
                        );
                    } else {
                        $dipVal =$jwb->jawaban_dipilih;
                        if (is_array($dipVal)) {
                            $dipStr = json_encode($dipVal, JSON_UNESCAPED_UNICODE);
                        } else {
                            $dipStr = (string) ($dipVal ?? '-');
                        }
                        $kunciStr = (string) ($snap['kunci_jawaban'] ?? '-');

                        $rincianItems[] = sprintf(
                            'No.%s [%s]: Pilih=%s | Kunci=%s',
                            $jwb->nomor_urut,$jenis,
                            $dipStr !== '' ?$dipStr : '-',
                            $kunciStr !== '' ?$kunciStr : '-'
                        );
                    }
                }

                $jenisUnik = collect($jenisList)
                    ->filter()
                    ->unique()
                    ->map(fn ($j) => str_replace('_', ' ', strtoupper($j)))
                    ->implode(', ');

                $durasiMenit = ($r->waktu_mulai &&$r->waktu_submit)
                    ? round($r->waktu_mulai->diffInSeconds($r->waktu_submit) / 60, 1)
                    : '-';

                fputcsv($out, [
                    $r->id,$r->pendaftaran?->nomor_pendaftaran ?? '-',
                    $r->pendaftaran?->nama_lengkap ?? '-',
                    $r->pendaftaran?->nisn ?? '-',
                    $r->pendaftaran?->jenjang?->nama ?? '-',
                    $r->paket?->judul ?? $r->judul_paket_snapshot ?? '-',
                    $jenisUnik !== '' ?$jenisUnik : '-',
                    $r->status === 'selesai' ? 'Selesai' : 'Sedang Mengerjakan',$r->waktu_mulai?->format('Y-m-d H:i:s') ?? '-',
                    $r->waktu_submit?->format('Y-m-d H:i:s') ?? '-',$durasiMenit,
                    $jawabans->count(),$r->jumlah_benar,
                    $r->jumlah_salah,$r->jumlah_kosong,
                    round($nilaiUraianManual, 2),$r->skor_akhir,
                    implode(' ; ', $rincianItems),
                ]);
            }

            fclose($out);
        }, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}