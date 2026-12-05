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

        $query = Pendaftaran::with(['jenjang', 'ujianPakets', 'ujianSesis.paket']);

        if ($request->filled('jenjang_id')) {
            $query->where('jenjang_id', $request->jenjang_id);
        }

        if ($request->filled('ujian_paket_id')) {
            $query->whereHas('ujianSesis', fn ($q) => $q->where('ujian_paket_id', $request->ujian_paket_id));
        }

        // Default filter ke 'selesai' jika parameter status tidak ada sama sekali di URL
        $status = $request->input('status', 'selesai');
        if ($status !== '') {
            $query->whereHas('ujianSesis', fn ($q) => $q->where('status', $status));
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

        $stats = [
            'total_peserta' => Pendaftaran::has('ujianSesis')->count(),
            'sedang_ujian'  => UjianSesi::where('status', 'sedang_ujian')->count(),
            'selesai'       => UjianSesi::where('status', 'selesai')->count(),
            'rata_rata'     => round((float) UjianSesi::where('status', 'selesai')->avg('skor_akhir'), 1),
        ];

        return view('admin.cbt.hasil.index', compact('pendaftars', 'jenjangs', 'pakets', 'stats'));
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
}