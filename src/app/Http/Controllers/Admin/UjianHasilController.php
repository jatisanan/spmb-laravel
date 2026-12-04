<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jenjang;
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

        $query = UjianSesi::with(['pendaftaran.jenjang', 'paket']);

        if ($request->filled('jenjang_id')) {
            $query->whereHas('pendaftaran', fn ($q) => $q->where('jenjang_id', $request->jenjang_id));
        }

        if ($request->filled('ujian_paket_id')) {
            $query->where('ujian_paket_id', $request->ujian_paket_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->whereHas('pendaftaran', function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nomor_pendaftaran', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%");
            });
        }

        $sesis = $query->latest('waktu_mulai')->paginate(15)->withQueryString();

        $stats = [
            'total_peserta' => UjianSesi::count(),
            'sedang_ujian'  => UjianSesi::where('status', 'sedang_ujian')->count(),
            'selesai'       => UjianSesi::where('status', 'selesai')->count(),
            'rata_rata'     => round((float) UjianSesi::where('status', 'selesai')->avg('skor_akhir'), 1),
        ];

        return view('admin.cbt.hasil.index', compact('sesis', 'jenjangs', 'pakets', 'stats'));
    }

    public function show(UjianSesi $sesi): View
    {
        $sesi->load([
            'pendaftaran.jenjang',
            'paket',
            'jawabans' => fn ($q) => $q->orderBy('nomor_urut')->with('soal'),
        ]);

        return view('admin.cbt.hasil.show', compact('sesi'));
    }

    public function reset(UjianSesi $sesi): RedirectResponse
    {
        // Hanya Super Admin yang diizinkan menghapus / mereset hasil ujian
        abort_unless(auth()->user()->role === 'super_admin', 403, 'Hanya Super Admin yang berhak menghapus atau mereset hasil ujian CBT.');

        $pendaftaran = $sesi->pendaftaran;
        $nama = $pendaftaran?->nama_lengkap ?? 'Peserta';

        DB::transaction(function () use ($sesi, $pendaftaran) {
            $sesi->jawabans()->delete();
            $sesi->delete();

            if ($pendaftaran) {
                $pendaftaran->update([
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

    public function export(Request $request)
    {
        $query = UjianSesi::with(['pendaftaran.jenjang', 'paket']);

        if ($request->filled('jenjang_id')) {
            $query->whereHas('pendaftaran', fn ($q) => $q->where('jenjang_id', $request->jenjang_id));
        }
        if ($request->filled('ujian_paket_id')) {
            $query->where('ujian_paket_id', $request->ujian_paket_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $rows = $query->latest('waktu_mulai')->get();
        $filename = 'rekap-hasil-cbt-' . date('Y-m-d') . '.csv';

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Nomor Pendaftaran', 'Nama Lengkap', 'NISN', 'Jenjang',
                'Paket Soal', 'Status', 'Waktu Mulai', 'Waktu Selesai',
                'Benar', 'Salah', 'Kosong', 'Skor Akhir',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->pendaftaran?->nomor_pendaftaran,
                    $r->pendaftaran?->nama_lengkap,
                    $r->pendaftaran?->nisn,
                    $r->pendaftaran?->jenjang?->nama,
                    $r->paket?->judul,
                    $r->status === 'selesai' ? 'Selesai' : 'Sedang Mengerjakan',
                    $r->waktu_mulai?->format('Y-m-d H:i:s'),
                    $r->waktu_submit?->format('Y-m-d H:i:s') ?? '-',
                    $r->jumlah_benar,
                    $r->jumlah_salah,
                    $r->jumlah_kosong,
                    $r->skor_akhir,
                ]);
            }

            fclose($out);
        }, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function monitorListData(Request $request)
    {
        $query = \App\Models\Pendaftaran::with(['jenjang', 'ujianSesi.jawabans.soal'])
            ->where('status_verifikasi', 'Terverifikasi')
            ->whereIn('status_ujian', ['Terjadwal', 'Ujian Dibuka', 'Sudah Ujian']);

        if ($request->filled('jenjang_id')) {
            $query->where('jenjang_id', $request->jenjang_id);
        }

        if ($request->filled('status_ujian')) {
            $query->where('status_ujian', $request->status_ujian);
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nomor_pendaftaran', 'like', "%{$search}%");
            });
        }

        $pendaftrans = $query->orderBy('nama_lengkap')->get()->map(function ($p) {
            $sesi = $p->ujianSesi;
            $statusUjian = $p->status_ujian;

            $badgeClass = 'bg-gray-100 text-gray-700';
            if ($statusUjian === 'Ujian Dibuka') $badgeClass = 'bg-amber-100 text-amber-800';
            elseif ($statusUjian === 'Sudah Ujian') $badgeClass = 'bg-emerald-100 text-emerald-800';
            elseif ($statusUjian === 'Terjadwal') $badgeClass = 'bg-blue-100 text-blue-800';

            // Inisialisasi default rincian
            $terjawab = 0;
            $totalSoal = 0;
            $benar = 0;
            $salah = 0;
            $kosong = 0;
            $skor = $sesi?->status === 'selesai' ? $sesi->skor_akhir : '—';

            if ($sesi) {
                $totalSoal = $sesi->jawabans->count();
                $terjawab  = $sesi->jawabans->whereNotNull('jawaban_dipilih')->where('jawaban_dipilih', '!=', '')->count();

                if ($sesi->status === 'selesai') {
                    $benar  = $sesi->jumlah_benar;
                    $salah  = $sesi->jumlah_salah;
                    $kosong = $sesi->jumlah_kosong;
                } else {
                    // Hitung sementara secara live saat sedang ujian
                    foreach ($sesi->jawabans as $jwb) {
                        $soal = $jwb->soal ?? (object) ($jwb->snapshot_soal ?? []);
                        $kunci = $soal->kunci_jawaban ?? null;

                        if (empty($jwb->jawaban_dipilih)) {
                            $kosong++;
                        } elseif ($kunci && strtoupper($jwb->jawaban_dipilih) === strtoupper($kunci)) {
                            $benar++;
                        } else {
                            $salah++;
                        }
                    }
                }
            }

            return [
                'id'                 => $p->id,
                'sesi_id'            => $sesi?->id,
                'nama'               => $p->nama_lengkap,
                'nomor_pendaftaran'  => $p->nomor_pendaftaran,
                'jenjang'            => $p->jenjang?->nama ?? '—',
                'status_ujian'       => $statusUjian,
                'badge_class'        => $badgeClass,
                'terjawab'           => $terjawab,
                'total_soal'         => $totalSoal,
                'benar'              => $benar,
                'salah'              => $salah,
                'kosong'             => $kosong,
                'skor'               => $skor,
                'url_detail'         => $sesi ? route('admin.cbt.hasil.show', $sesi) : null,
                'url_buka_satuan'    => route('admin.cbt.monitor.buka-satuan', $p),
            ];
        });

        return response()->json([
            'timestamp' => now()->format('H:i:s'),
            'total'     => $pendaftrans->count(),
            'data'      => $pendaftrans,
        ]);
    }

    public function bukaSatuan(\App\Models\Pendaftaran $pendaftaran): RedirectResponse
    {
        $pendaftaran->update(['status_ujian' => 'Ujian Dibuka']);
        return back()->with('success', "Akses ujian untuk {$pendaftaran->nama_lengkap} berhasil dibuka.");
    }

    public function bukaUjianMassal(Request $request): RedirectResponse
    {
        $jenjangId = $request->input('jenjang_id');

        // Pastikan hanya membuka peserta yang benar-benar berstatus 'Terjadwal'
        $query = \App\Models\Pendaftaran::where('status_ujian', 'Terjadwal')
            ->where('status_verifikasi', 'Terverifikasi');

        if ($jenjangId) {
            $query->where('jenjang_id', $jenjangId);
        }

        $count = $query->count();

        if ($count === 0) {
            return back()->with('error', 'Tidak ada peserta dengan status Terjadwal yang ditemukan untuk dibuka ujiannya.');
        }

        $query->update([
            'status_ujian' => 'Ujian Dibuka',
        ]);

        return back()->with('success', "Berhasil! Status ujian untuk {$count} peserta yang terjadwal telah diubah menjadi 'Ujian Dibuka'.");
    }

    /**
     * Halaman Live Monitoring Peserta Sedang Ujian (Ruang Pengawas).
     */
    public function monitor(): View
    {
        $jenjangs = Jenjang::where('aktif', true)->orderBy('urutan')->get();
        $pakets   = UjianPaket::with('jenjang')->orderBy('judul')->get();

        return view('admin.cbt.monitor', compact('jenjangs', 'pakets'));
    }

    /**
     * Endpoint JSON untuk polling real-time data peserta yang sedang ujian.
     */
    public function monitorData(Request $request)
    {
        $query = UjianSesi::with([
            'pendaftaran.jenjang',
            'paket',
        ])
        ->withCount([
            'jawabans as total_soal',
            'jawabans as terjawab_count' => fn ($q) => $q->whereNotNull('jawaban_dipilih')->where('jawaban_dipilih', '!=', ''),
            'jawabans as ragu_count'     => fn ($q) => $q->where('ragu_ragu', true),
        ])
        ->withMax('jawabans', 'updated_at')
        ->where('status', 'sedang_ujian');

        if ($request->filled('jenjang_id')) {
            $query->whereHas('pendaftaran', fn ($q) => $q->where('jenjang_id', $request->jenjang_id));
        }

        if ($request->filled('ujian_paket_id')) {
            $query->where('ujian_paket_id', $request->ujian_paket_id);
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->whereHas('pendaftaran', function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nomor_pendaftaran', 'like', "%{$search}%");
            });
        }

        $sesis = $query->orderBy('waktu_mulai')->get()->map(function ($sesi) {
            $sisaDetik = max(0, now()->diffInSeconds($sesi->waktu_selesai_seharusnya, false));
            $terjawab  = (int) $sesi->terjawab_count;
            $total     = max(1, (int) $sesi->total_soal);
            $persen    = round(($terjawab / $total) * 100);

            $aktivitasTerakhir = $sesi->jawabans_max_updated_at
                ? \Carbon\Carbon::parse($sesi->jawabans_max_updated_at)->diffForHumans()
                : 'Baru masuk ruang';

            return [
                'id'                 => $sesi->id,
                'nama'               => $sesi->pendaftaran?->nama_lengkap ?? '—',
                'nomor_pendaftaran'  => $sesi->pendaftaran?->nomor_pendaftaran ?? '—',
                'jenjang'            => $sesi->pendaftaran?->jenjang?->nama ?? '—',
                'paket'              => $sesi->paket?->judul ?? '—',
                'waktu_mulai'        => $sesi->waktu_mulai?->format('H:i:s'),
                'sisa_detik'         => (int) $sisaDetik,
                'waktu_habis'        => $sisaDetik <= 0,
                'terjawab'           => $terjawab,
                'total_soal'         => (int) $sesi->total_soal,
                'ragu'               => (int) $sesi->ragu_count,
                'persen'             => $persen,
                'aktivitas_terakhir' => $aktivitasTerakhir,
                'url_detail'         => route('admin.cbt.hasil.show', $sesi),
                'url_paksa_selesai'  => route('admin.cbt.monitor.paksa-selesai', $sesi),
            ];
        });

        return response()->json([
            'timestamp' => now()->format('H:i:s'),
            'total_aktif' => $sesis->count(),
            'data' => $sesis,
        ]);
    }

    /**
     * Paksa selesaikan & koreksi otomatis sesi ujian yang menggantung / waktunya habis.
     */
    public function paksaSelesai(UjianSesi $sesi): RedirectResponse
    {
        if ($sesi->status === 'selesai') {
            return back()->with('success', 'Sesi ujian ini sudah berstatus selesai.');
        }

        $pendaftaran = $sesi->pendaftaran;
        $nama = $pendaftaran?->nama_lengkap ?? 'Peserta';

        DB::transaction(function () use ($sesi, $pendaftaran) {
            $sesi->loadMissing('jawabans.soal');

            $benar      = 0;
            $salah      = 0;
            $kosong     = 0;
            $totalBobot = 0;
            $bobotBenar = 0;

            foreach ($sesi->jawabans as $jwb) {
                $soal = $jwb->soal;
                if (! $soal) continue;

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

            $skorAkhir = $totalBobot > 0 ? round(($bobotBenar / $totalBobot) * 100, 2) : 0;

            $sesi->update([
                'waktu_submit'  => now(),
                'status'        => 'selesai',
                'jumlah_benar'  => $benar,
                'jumlah_salah'  => $salah,
                'jumlah_kosong' => $kosong,
                'skor_akhir'    => $skorAkhir,
            ]);

            if ($pendaftaran) {
                $nilaiFormatted = fmod($skorAkhir, 1) == 0
                    ? (string) (int) $skorAkhir
                    : number_format($skorAkhir, 2, '.', '');

                $pendaftaran->update([
                    'status_ujian' => 'Sudah Ujian',
                    'nilai_ujian'  => $nilaiFormatted,
                ]);
            }
        });

        return back()->with('success', "Ujian milik {$nama} berhasil diselesaikan dan dikoreksi otomatis.");
    }
    
}