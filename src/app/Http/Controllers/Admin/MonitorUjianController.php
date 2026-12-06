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

class MonitorUjianController extends Controller
{
    public function index(): View
    {
        $jenjangs = Jenjang::where('aktif', true)->orderBy('urutan')->get();

        $paketUjianByJenjang = UjianPaket::where('aktif', true)
            ->withCount(['soals', 'soalsPgKompleks', 'soalsBenarSalah', 'soalsAngket', 'soalUraians'])
            ->orderBy('judul')
            ->get()
            ->groupBy('jenjang_id')
            ->map(function ($list) {
                return $list->map(function ($p) {
                    $totalSoal = $p->soals_count
                        + $p->soals_pg_kompleks_count
                        + $p->soals_benar_salah_count
                        + $p->soals_angket_count
                        + $p->soal_uraians_count;
                    return [
                        'id'           => $p->id,
                        'judul'        => $p->judul,
                        'soals_count'  => $totalSoal,
                        'durasi_menit' => $p->durasi_menit,
                    ];
                })->values();
            });

        return view('admin.cbt.monitor', compact('jenjangs', 'paketUjianByJenjang'));
    }

    public function listData(Request $request)
    {
        $baseQuery = Pendaftaran::whereIn('status_ujian', ['Terjadwal', 'Ujian Dibuka']);

        if ($request->filled('jenjang_id')) {
            $baseQuery->where('jenjang_id', $request->jenjang_id);
        }

        $totalAll = (clone $baseQuery)->count();
        $totalTerjadwal = (clone $baseQuery)->where('status_ujian', 'Terjadwal')->count();
        $totalDibuka = (clone $baseQuery)->where('status_ujian', 'Ujian Dibuka')->count();

        $query = clone $baseQuery;

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('nomor_pendaftaran', 'like', "%{$q}%");
            });
        }

        if ($request->filled('jenjang_id')) {
            $query->where('jenjang_id', $request->jenjang_id);
        }

        if ($request->filled('status_ujian') && in_array($request->status_ujian, ['Terjadwal', 'Ujian Dibuka'])) {
            $query->where('status_ujian', $request->status_ujian);
        }

        $pendaftars = $query->with(['jenjang', 'ujianPakets', 'ujianSesis'])->latest()->get();

        $data = $pendaftars->map(function ($p) {
            $sesis = $p->ujianSesis ?? collect();
            $paketAssigned = $p->ujianPakets ?? collect();

            $avgSkor = $sesis->count() > 0 ? $sesis->avg('skor_akhir') : 0;
            $skorFormatted = $avgSkor > 0 ? number_format($avgSkor, 1, '.', '') . '%' : '—';

            $totalSoalAll = 0;
            $terjawabAll = 0;
            foreach ($sesis as $sesi) {
                $totalSoalAll += $sesi->jawabans->count();
                $terjawabAll += $sesi->jawabans->filter(fn($j) => !empty($j->jawaban_dipilih) || !empty($j->jawaban_teks))->count();
            }

            $tahapList = $paketAssigned->map(function ($paket) use ($sesis) {
                $sesiPaket = $sesis->firstWhere('ujian_paket_id', $paket->id);

                $tipes = [];
                if ($paket->soals()->count() > 0) $tipes[] = 'Standar';
                if (method_exists($paket, 'soalUraians') && $paket->soalUraians()->count() > 0) $tipes[] = 'Uraian';
                if (method_exists($paket, 'soalsAngket') && $paket->soalsAngket()->count() > 0) $tipes[] = 'Angket';
                $tipeSoalLabel = count($tipes) > 0 ? implode(', ', $tipes) : 'CBT';

                $skorPaket = null;
                if ($sesiPaket && $sesiPaket->status === 'selesai') {
                    $skorPaket = fmod($sesiPaket->skor_akhir, 1) == 0
                        ? (int) $sesiPaket->skor_akhir
                        : number_format($sesiPaket->skor_akhir, 1, '.', '');
                }

                return [
                    'judul_paket' => $paket->judul ?? 'Paket Ujian',
                    'tipe_soal'   => $tipeSoalLabel,
                    'status'      => $sesiPaket ? $sesiPaket->status : 'belum_mulai',
                    'skor'        => $skorPaket,
                ];
            });

            $statusUjian = $p->status_ujian ?? 'Terjadwal';

            return [
                'id'                => $p->id,
                'jenjang_id'        => $p->jenjang_id,
                'ujian_paket_ids'   => $p->ujianPakets->pluck('id')->map(fn($id) => (string) $id)->values()->toArray(), // ⬅️ TAMBAHAN
                'nama'              => $p->nama_lengkap ?? '-',
                'nomor_pendaftaran' => $p->nomor_pendaftaran ?? '-',
                'jenjang'           => $p->jenjang?->nama ?? '-',
                'status_ujian'      => $statusUjian,
                'badge_class'       => match($statusUjian) {
                    'Ujian Dibuka' => 'bg-purple-100 text-purple-800',
                    'Terjadwal'    => 'bg-sky-100 text-sky-800',
                    default        => 'bg-amber-100 text-amber-800'
                },
                'total_soal'        => $totalSoalAll,
                'terjawab'          => $terjawabAll,
                'skor'              => $p->nilai_ujian ?? $skorFormatted,
                'url_buka_satuan'   => route('admin.cbt.monitor.buka-satuan', $p),
                'url_detail'        => route('admin.pendaftaran.show', $p),
                'tahap_list'        => $tahapList,
            ];
        });

        return response()->json([
            'data'             => $data,
            'total'            => $data->count(),
            'global_total'     => $totalAll,
            'global_terjadwal' => $totalTerjadwal,
            'global_dibuka'    => $totalDibuka,
            'timestamp'        => now()->format('H:i:s')
        ]);
    }

    /**
     * Buka ujian untuk satu peserta.
     * - Jika metode CBT Internal → WAJIB pilih paket soal.
     * - Jika metode Link Eksternal → tidak perlu paket.
     */
    public function bukaSatuan(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $metode = $pendaftaran->metode_ujian ?? 'link_eksternal';

        if ($metode === 'cbt_internal') {
            // WAJIB pilih paket soal jika CBT internal
            $validated = $request->validate([
                'ujian_paket_ids'   => ['required', 'array', 'min:1'],
                'ujian_paket_ids.*' => ['exists:ujian_pakets,id'],
            ], [
                'ujian_paket_ids.required' => 'Silakan pilih minimal satu paket soal CBT terlebih dahulu.',
                'ujian_paket_ids.min'      => 'Pilih minimal satu paket soal CBT.',
            ]);

            $pendaftaran->ujianPakets()->sync($validated['ujian_paket_ids']);
        }

        $pendaftaran->update(['status_ujian' => 'Ujian Dibuka']);

        return back()->with('success', "Akses ujian untuk {$pendaftaran->nama_lengkap} berhasil dibuka.");
    }

    public function bukaMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenjang_id'        => ['nullable', 'exists:jenjangs,id'],
            'ujian_paket_ids'   => ['required', 'array', 'min:1'],
            'ujian_paket_ids.*' => ['exists:ujian_pakets,id'],
        ], [
            'ujian_paket_ids.required' => 'Silakan pilih minimal satu paket soal terlebih dahulu.',
        ]);

        $query = Pendaftaran::where('status_ujian', 'Terjadwal')
            ->where('status_verifikasi', 'Terverifikasi')
            ->where('metode_ujian', 'cbt_internal');

        if (!empty($validated['jenjang_id'])) {
            $query->where('jenjang_id', $validated['jenjang_id']);
        }

        $pendaftarans = $query->get();
        $count = $pendaftarans->count();

        if ($count === 0) {
            return back()->with('error', 'Tidak ada peserta CBT Internal berstatus Terjadwal untuk dibuka.');
        }

        foreach ($pendaftarans as $p) {
            $p->ujianPakets()->sync($validated['ujian_paket_ids']);
            $p->update(['status_ujian' => 'Ujian Dibuka']);
        }

        return back()->with('success', "Berhasil! {$count} peserta dibuka ujiannya dengan paket terpilih.");
    }

    public function bukaTerpilih(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pendaftaran_ids'   => ['required', 'array', 'min:1'],
            'pendaftaran_ids.*' => ['integer', 'exists:pendaftarans,id'],
            'ujian_paket_ids'   => ['required', 'array', 'min:1'],
            'ujian_paket_ids.*' => ['exists:ujian_pakets,id'],
        ], [
            'ujian_paket_ids.required' => 'Silakan pilih minimal satu paket soal terlebih dahulu.',
        ]);

        $query = Pendaftaran::whereIn('id', $validated['pendaftaran_ids'])
            ->where('status_ujian', 'Terjadwal')
            ->where('status_verifikasi', 'Terverifikasi')
            ->whereHas('pembayaran', fn($q) => $q->where('status', 'Terverifikasi'));

        $pendaftarans = $query->get();
        $jumlah = $pendaftarans->count();

        $ditolak = count($validated['pendaftaran_ids']) - $jumlah;

        if ($jumlah === 0) {
            return back()->with('error', 'Tidak ada peserta terpilih yang memenuhi syarat.');
        }

        foreach ($pendaftarans as $p) {
            $p->ujianPakets()->sync($validated['ujian_paket_ids']);
            $p->update(['status_ujian' => 'Ujian Dibuka']);
        }

        $msg = "Berhasil! {$jumlah} peserta terpilih dibuka ujiannya dengan paket terpilih.";
        if ($ditolak > 0) {
            $msg .= " {$ditolak} peserta dilewati karena belum memenuhi syarat.";
        }

        return back()->with('success', $msg);
    }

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

                if (empty($jwb->jawaban_dipilih) && empty($jwb->jawaban_teks)) {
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