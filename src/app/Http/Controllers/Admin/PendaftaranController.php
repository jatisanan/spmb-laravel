<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jenjang;
use App\Models\Pendaftaran;
use App\Models\UjianPaket;
use App\Models\BerkasPendaftaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\View\View;

class PendaftaranController extends Controller
{
    public function index(Request $request): View
    {
        $jenjangs = Jenjang::where('aktif', true)->orderBy('urutan')->get();
        $perPage  = $request->input('per_page', 10);

        $paginated = [];

        foreach ($jenjangs as $j) {
            if ($request->filled('jenjang_id') && (int) $request->jenjang_id !== $j->id) {
                continue;
            }

            $q = Pendaftaran::with(['jenjang', 'gelombang', 'pembayaran', 'berkas', 'ujianPaket'])
                ->where('jenjang_id', $j->id);

            if ($request->filled('status_verifikasi')) {
                $q->where('status_verifikasi', $request->status_verifikasi);
            }
            if ($request->filled('status_kelulusan')) {
                $q->where('status_kelulusan', $request->status_kelulusan);
            }
            if ($request->filled('q')) {
                $search = $request->q;
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nomor_pendaftaran', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('no_whatsapp', 'like', "%{$search}%");
                });
            }

            $items = $q->latest()->paginate($perPage, ['*'], 'page_' . $j->id)->withQueryString();

            $paginated[$j->id] = [
                'jenjang' => $j,
                'items'   => $items,
            ];
        }

        // Ambil daftar paket CBT aktif dikelompokkan berdasarkan jenjang_id dengan hitungan semua jenis soal
        $paketUjianByJenjang = UjianPaket::where('aktif', true)
            ->withCount(['soals', 'soalsPgKompleks', 'soalsBenarSalah', 'soalsAngket', 'soalUraians'])
            ->orderBy('judul')
            ->get()
            ->groupBy('jenjang_id')
            ->map(function ($list) {
                return $list->map(function ($p) {
                    // Total semua soal dari berbagai tipe (sesuaikan property withCount Laravel)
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

        $stats = [
            'total'               => Pendaftaran::count(),
            'menunggu_verifikasi' => Pendaftaran::where('status_verifikasi', 'Menunggu Verifikasi')->count(),
            'terverifikasi'       => Pendaftaran::where('status_verifikasi', 'Terverifikasi')->count(),
            'lulus'               => Pendaftaran::where('status_kelulusan', 'Lulus')->count(),
            'breakdown'           => [
                'total'                    => $this->breakdown(Pendaftaran::query()),
                'verifikasi_menunggu'      => $this->breakdown(Pendaftaran::where('status_verifikasi', 'Menunggu Verifikasi')),
                'verifikasi_terverifikasi' => $this->breakdown(Pendaftaran::where('status_verifikasi', 'Terverifikasi')),
                'lulus'                    => $this->breakdown(Pendaftaran::where('status_kelulusan', 'Lulus')),
            ],
        ];

        return view('admin.pendaftaran.index', compact('paginated', 'jenjangs', 'stats', 'paketUjianByJenjang'));
    }

    private function breakdown($query): array
    {
        $rows = (clone $query)
            ->join('jenjangs', 'pendaftarans.jenjang_id', '=', 'jenjangs.id')
            ->selectRaw('LOWER(jenjangs.nama) as jenjang_nama, pendaftarans.jenis_kelamin, COUNT(*) as total')
            ->groupBy('jenjang_nama', 'pendaftarans.jenis_kelamin')
            ->get();

        $out = [
            'smp' => ['total' => 0, 'laki' => 0, 'perempuan' => 0],
            'sma' => ['total' => 0, 'laki' => 0, 'perempuan' => 0],
        ];

        foreach ($rows as $row) {
            $key = str_contains($row->jenjang_nama, 'smp')
                ? 'smp'
                : (str_contains($row->jenjang_nama, 'sma') ? 'sma' : null);

            if (! $key) {
                continue;
            }

            $count = (int) $row->total;
            $out[$key]['total'] += $count;

            if ($row->jenis_kelamin === 'Laki-laki') {
                $out[$key]['laki'] += $count;
            } elseif ($row->jenis_kelamin === 'Perempuan') {
                $out[$key]['perempuan'] += $count;
            }
        }

        return $out;
    }

    public function show(Pendaftaran $pendaftaran): View
    {
        $pendaftaran->load(['jenjang', 'gelombang', 'berkas', 'pembayaran', 'user', 'ujianPaket', 'ujianSesi']);
        return view('admin.pendaftaran.show', compact('pendaftaran'));
    }

    public function storeBerkas(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'string', 'max:50'],
            'file'  => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'], // maks 5MB
        ]);

        // Jika jenis berkas yang sama sudah ada, hapus file lamanya agar tidak menumpuk
        $existing = $pendaftaran->berkas()->where('jenis', $validated['jenis'])->first();
        if ($existing) {
            if ($existing->file_path) {
                Storage::disk('public')->delete($existing->file_path);
            }
            $existing->delete();
        }

        $file = $request->file('file');
        $path = $file->store('berkas/' . $pendaftaran->id, 'public');

        $pendaftaran->berkas()->create([
            'jenis'     => $validated['jenis'],
            'file_path' => $path,
            'nama_asli' => $file->getClientOriginalName(),
            'verified'  => true, // Otomatis terverifikasi karena diunggah langsung oleh admin
        ]);

        return back()->with('success', 'Berkas pendaftaran berhasil ditambahkan.');
    }

    public function updateBerkas(Request $request, Pendaftaran $pendaftaran, BerkasPendaftaran $berkas): RedirectResponse
    {
        abort_unless($berkas->pendaftaran_id === $pendaftaran->id, 404);

        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'], // maks 5MB
        ]);

        if ($berkas->file_path) {
            Storage::disk('public')->delete($berkas->file_path);
        }

        $file = $request->file('file');
        $path = $file->store('berkas/' . $pendaftaran->id, 'public');

        $berkas->update([
            'file_path' => $path,
            'nama_asli' => $file->getClientOriginalName(),
            'verified'  => true,
        ]);

        return back()->with('success', "Berkas {$berkas->label} berhasil diganti.");
    }

    public function destroyBerkas(Pendaftaran $pendaftaran, BerkasPendaftaran $berkas): RedirectResponse
    {
        abort_unless($berkas->pendaftaran_id === $pendaftaran->id, 404);

        $label = $berkas->label;

        if ($berkas->file_path) {
            Storage::disk('public')->delete($berkas->file_path);
        }

        $berkas->delete();

        return back()->with('success', "Berkas {$label} berhasil dihapus.");
    }

    public function edit(Pendaftaran $pendaftaran): View
    {
        $jenjangs = Jenjang::where('aktif', true)->orderBy('urutan')->get();
        return view('admin.pendaftaran.edit', compact('pendaftaran', 'jenjangs'));
    }

    public function update(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $validated = $request->validate([
            'jenjang_id'    => ['required', 'exists:jenjangs,id'],
            'nama_lengkap'  => ['required', 'string', 'max:255'],
            'nisn'          => ['required', 'string', 'max:20'],
            'tempat_lahir'  => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'asal_sekolah'  => ['required', 'string', 'max:255'],
            'alamat'        => ['required', 'string'],
            'no_whatsapp'   => ['required', 'string', 'max:25'],
            'email'         => ['nullable', 'email', 'max:255'],
            'nama_ayah'     => ['nullable', 'string', 'max:255'],
            'nama_ibu'      => ['nullable', 'string', 'max:255'],
        ]);

        $pendaftaran->update($validated);

        return redirect()
            ->route('admin.pendaftaran.show', $pendaftaran)
            ->with('success', 'Data pendaftar berhasil diperbarui.');
    }

    public function updateVerifikasi(Request $request, Pendaftaran $pendaftaran): RedirectResponse|JsonResponse
    {
        $statusBayar = $pendaftaran->pembayaran?->status ?? 'Belum Bayar';
        if ($statusBayar !== 'Terverifikasi') {
            $msg = 'Pembayaran pendaftar harus terverifikasi terlebih dahulu.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'status_verifikasi'  => ['required', 'in:Menunggu Verifikasi,Terverifikasi,Perlu Perbaikan'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['status_verifikasi'] === 'Perlu Perbaikan') {
            $validated['status_ujian']         = 'Belum Dijadwalkan';
            $validated['metode_ujian']         = 'link_eksternal';
            $validated['ujian_paket_id']       = null;
            $validated['tanggal_ujian']        = null;
            $validated['link_ujian']           = null;
            $validated['nilai_ujian']          = null;
            $validated['status_kelulusan']     = 'Menunggu Hasil';
            $validated['status_daftar_ulang']  = 'Belum Dibuka';
            $validated['tanggal_daftar_ulang'] = null;
            $validated['link_daftar_ulang']    = null;
        }

        $pendaftaran->update($validated);
        $pendaftaran->load(['pembayaran', 'jenjang']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status verifikasi diperbarui.',
                'data'    => $this->rowData($pendaftaran),
            ]);
        }

        return back()->with('success', 'Status verifikasi diperbarui.');
    }

    public function updateUjian(Request $request, Pendaftaran $pendaftaran): RedirectResponse|JsonResponse
    {
        if ($pendaftaran->status_verifikasi !== 'Terverifikasi') {
            $msg = 'Pendaftar harus terverifikasi terlebih dahulu sebelum menjadwalkan ujian.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'status_ujian'      => ['required', 'in:Belum Dijadwalkan,Terjadwal,Ujian Dibuka,Sudah Ujian'],
            'metode_ujian'      => ['nullable', 'in:link_eksternal,cbt_internal'],
            'ujian_paket_ids'   => ['nullable', 'array'],
            'ujian_paket_ids.*' => ['exists:ujian_pakets,id'],
            'tanggal_ujian'     => ['nullable', 'date'],
            'link_ujian'        => ['nullable', 'url', 'max:500'],
            'nilai_ujian'       => ['nullable', 'string', 'max:20'],
        ]);

        $status = $validated['status_ujian'];
        $metode = $validated['metode_ujian'] ?? 'cbt_internal';

        // ===== Validasi khusus per status =====

        // 1. Terjadwal WAJIB punya tanggal
        if ($status === 'Terjadwal' && empty($validated['tanggal_ujian'])) {
            $msg = 'Tanggal ujian wajib diisi saat penjadwalan.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        // 2. Ujian Dibuka / Sudah Ujian WAJIB punya metode yang jelas
        if (in_array($status, ['Ujian Dibuka', 'Sudah Ujian'], true) && empty($validated['metode_ujian'])) {
            $msg = 'Jenis ujian wajib dipilih sebelum membuka/menyelesaikan ujian.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        // 3. CBT wajib pilih minimal 1 paket (HANYA saat Ujian Dibuka / Sudah Ujian)
        if (in_array($status, ['Ujian Dibuka', 'Sudah Ujian'], true) && $metode === 'cbt_internal' && empty($validated['ujian_paket_ids'])) {
            $msg = 'Silakan pilih minimal satu Paket Soal CBT tahapan tes.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        // 4. Link eksternal wajib isi link saat Ujian Dibuka / Sudah Ujian
        if (in_array($status, ['Ujian Dibuka', 'Sudah Ujian'], true)
            && $metode === 'link_eksternal'
            && empty($validated['link_ujian'])) {
            $msg = 'Link ujian wajib diisi untuk metode Link Eksternal.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        // ===== Simpan =====

        if ($status === 'Belum Dijadwalkan') {
            $pendaftaran->update([
                'status_ujian'         => $status,
                'metode_ujian'         => 'link_eksternal',
                'tanggal_ujian'        => null,
                'link_ujian'           => null,
                'nilai_ujian'          => null,
                'status_kelulusan'     => 'Menunggu Hasil',
                'status_daftar_ulang'  => 'Belum Dibuka',
                'tanggal_daftar_ulang' => null,
                'link_daftar_ulang'    => null,
            ]);
            $pendaftaran->ujianPakets()->sync([]);
        } else {
            // Tanggal: hanya disimpan kalau Terjadwal, atau kalau sudah ada nilai lama
            // dan status masih Ujian Dibuka/Sudah Ujian (agar tidak hilang saat naik status)
            $tanggal = $validated['tanggal_ujian'] ?? null;
            if (in_array($status, ['Ujian Dibuka', 'Sudah Ujian'], true) && empty($tanggal)) {
                $tanggal = $pendaftaran->tanggal_ujian?->format('Y-m-d');
            }

            $pendaftaran->update([
                'status_ujian'  => $status,
                'metode_ujian'  => $metode,
                'tanggal_ujian' => $tanggal,
                'link_ujian'    => $metode === 'link_eksternal' ? ($validated['link_ujian'] ?? null) : null,
                'nilai_ujian'   => $status === 'Sudah Ujian' ? ($validated['nilai_ujian'] ?? null) : null,
            ]);

            if ($metode === 'cbt_internal') {
                $pendaftaran->ujianPakets()->sync($validated['ujian_paket_ids'] ?? []);
            } else {
                $pendaftaran->ujianPakets()->sync([]);
            }
        }

        $pendaftaran->load(['pembayaran', 'jenjang', 'ujianPakets']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data tahapan ujian berhasil diperbarui.',
                'data'    => $this->rowData($pendaftaran),
            ]);
        }

        return back()->with('success', 'Data tahapan ujian berhasil diperbarui.');
    }

    public function updateKelulusan(Request $request, Pendaftaran $pendaftaran): RedirectResponse|JsonResponse
    {
        if ($pendaftaran->status_ujian !== 'Sudah Ujian') {
            $msg = 'Ujian pendaftar harus sudah terlaksana terlebih dahulu.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'status_kelulusan' => ['required', 'in:Menunggu Hasil,Lulus,Tidak Lulus'],
        ]);

        if ($validated['status_kelulusan'] === 'Lulus' && $pendaftaran->status_daftar_ulang === 'Belum Dibuka') {
            $validated['status_daftar_ulang'] = 'Belum Daftar Ulang';
        } elseif ($validated['status_kelulusan'] !== 'Lulus') {
            $validated['status_daftar_ulang']  = 'Belum Dibuka';
            $validated['tanggal_daftar_ulang'] = null;
            $validated['link_daftar_ulang']    = null;
        }

        $pendaftaran->update($validated);
        $pendaftaran->load(['pembayaran', 'jenjang']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status kelulusan diperbarui.',
                'data'    => $this->rowData($pendaftaran),
            ]);
        }

        return back()->with('success', 'Status kelulusan diperbarui.');
    }

    public function updateDaftarUlang(Request $request, Pendaftaran $pendaftaran): RedirectResponse|JsonResponse
    {
        if ($pendaftaran->status_kelulusan !== 'Lulus') {
            $msg = 'Hanya pendaftar yang lulus yang bisa diatur daftar ulang.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'status_daftar_ulang'  => ['required', 'in:Belum Dibuka,Belum Daftar Ulang,Sudah Daftar Ulang'],
            'tanggal_daftar_ulang' => ['nullable', 'date'],
            'link_daftar_ulang'    => ['nullable', 'url', 'max:500'],
        ]);

        if ($validated['status_daftar_ulang'] !== 'Sudah Daftar Ulang') {
            $validated['tanggal_daftar_ulang'] = null;
        }

        $pendaftaran->update($validated);
        $pendaftaran->load(['pembayaran', 'jenjang']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status daftar ulang diperbarui.',
                'data'    => $this->rowData($pendaftaran),
            ]);
        }

        return back()->with('success', 'Status daftar ulang diperbarui.');
    }

    public function destroy(Pendaftaran $pendaftaran): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Hanya Super Admin yang bisa menghapus data pendaftar.');

        $pendaftaran->load(['berkas', 'pembayaran']);

        foreach ($pendaftaran->berkas as $b) {
            if ($b->file_path) {
                Storage::disk('public')->delete($b->file_path);
            }
        }

        if ($pendaftaran->pembayaran?->bukti_bayar) {
            Storage::disk('public')->delete($pendaftaran->pembayaran->bukti_bayar);
        }

        $nomor = $pendaftaran->nomor_pendaftaran;
        $nama  = $pendaftaran->nama_lengkap;
        $user  = $pendaftaran->user;

        $pendaftaran->delete();

        if ($user && $user->role === 'student' && ! $user->pendaftaran) {
            $user->delete();
        }

        return redirect()
            ->route('admin.pendaftaran.index')
            ->with('success', "Pendaftar {$nomor} ({$nama}) berhasil dihapus.");
    }

    public function export(Request $request)
    {
        $query = Pendaftaran::with(['jenjang', 'gelombang', 'pembayaran']);

        if ($request->filled('jenjang_id')) {
            $query->where('jenjang_id', $request->jenjang_id);
        }
        if ($request->filled('status_verifikasi')) {
            $query->where('status_verifikasi', $request->status_verifikasi);
        }
        if ($request->filled('status_kelulusan')) {
            $query->where('status_kelulusan', $request->status_kelulusan);
        }
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($sub) use ($search) {
                $sub->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nomor_pendaftaran', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('no_whatsapp', 'like', "%{$search}%");
            });
        }

        $rows = $query->latest()->get();

        $filename = 'pendaftaran-spmb-' . date('Y-m-d') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Nomor Pendaftaran', 'Jenjang', 'Gelombang', 'Nama Lengkap', 'NISN',
                'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'Asal Sekolah',
                'Alamat', 'No WhatsApp', 'Email', 'Nama Ayah', 'Nama Ibu',
                'Status Pembayaran', 'Verifikasi', 'Status Ujian', 'Metode Ujian',
                'Tanggal Ujian', 'Link Ujian', 'Nilai Ujian', 'Kelulusan', 'Daftar Ulang', 'Tanggal Daftar',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->nomor_pendaftaran,
                    $r->jenjang->nama, $r->gelombang?->nama,
                    $r->nama_lengkap, $r->nisn,
                    $r->tempat_lahir, $r->tanggal_lahir?->format('Y-m-d'),
                    $r->jenis_kelamin, $r->asal_sekolah,
                    $r->alamat, $r->no_whatsapp,
                    $r->email, $r->nama_ayah,
                    $r->nama_ibu, $r->pembayaran?->status ?? 'Belum Bayar',
                    $r->status_verifikasi,
                    $r->status_ujian, $r->metode_ujian ?? 'link_eksternal',
                    $r->tanggal_ujian?->format('Y-m-d'), $r->link_ujian,
                    $r->nilai_ujian, $r->status_kelulusan,
                    $r->status_daftar_ulang, $r->created_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function rowData(Pendaftaran $p): array
    {
        $statusPembayaran = $p->pembayaran?->status ?? 'Belum Bayar';

        return [
            'id'                   => $p->id,
            'jenjang_id'           => (string) $p->jenjang_id,
            'jenjang_nama'         => $p->jenjang?->nama ?? '',
            'nomor'                => $p->nomor_pendaftaran,
            'nama'                 => $p->nama_lengkap,
            'status_pembayaran'    => $statusPembayaran,
            'status_verifikasi'    => $p->status_verifikasi,
            'catatan_verifikasi'   => $p->catatan_verifikasi ?? '',
            'status_ujian'         => $p->status_ujian,
            'metode_ujian'         => $p->metode_ujian ?? 'link_eksternal',
            'ujian_paket_ids'      => $p->ujianPakets->pluck('id')->map(fn($id) => (string)$id)->toArray(),
            'tanggal_ujian'        => $p->tanggal_ujian?->format('Y-m-d') ?? '',
            'link_ujian'           => $p->link_ujian ?? '',
            'nilai_ujian'          => $p->nilai_ujian ?? '',
            'status_kelulusan'     => $p->status_kelulusan,
            'status_daftar_ulang'  => $p->status_daftar_ulang,
            'tanggal_daftar_ulang' => $p->tanggal_daftar_ulang?->format('Y-m-d') ?? '',
            'link_daftar_ulang'    => $p->link_daftar_ulang ?? '',
            'bisa_verifikasi'      => $statusPembayaran === 'Terverifikasi' ? '1' : '0',
            'bisa_ujian'           => $p->status_verifikasi === 'Terverifikasi' ? '1' : '0',
            'bisa_lulus'           => $p->status_ujian === 'Sudah Ujian' ? '1' : '0',
            'bisa_daftar_ulang'    => $p->status_kelulusan === 'Lulus' ? '1' : '0',
        ];
    }

    public function downloadKartu(Pendaftaran $pendaftaran)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        // Load relasi yang dibutuhkan oleh view PDF
        $pendaftaran->load(['jenjang', 'gelombang', 'berkas', 'user']);

        $info = [
            'header_kicker' => \App\Models\PengaturanSitus::get('header_kicker', 'Pondok Pesantren'),
            'header_name' => \App\Models\PengaturanSitus::get('header_name', 'Jati Sanan'),
            'logo_base64' => $this->getLogoBase64(),
            'yayasan_nama' => \App\Models\PengaturanSitus::get('yayasan_nama', 'Yayasan Pendidikan dan Dakwah Jati Sanan'),
            'yayasan_singkat' => \App\Models\PengaturanSitus::get('yayasan_singkat', 'LPD Jati Sanan'),
            'yayasan_alamat' => \App\Models\PengaturanSitus::get('yayasan_alamat', ''),
            'yayasan_kota' => \App\Models\PengaturanSitus::get('yayasan_kota', ''),
            'yayasan_telp' => \App\Models\PengaturanSitus::get('yayasan_telp', ''),
            'yayasan_email' => \App\Models\PengaturanSitus::get('yayasan_email', ''),
            'yayasan_website' => \App\Models\PengaturanSitus::get('yayasan_website', ''),
            'yayasan_tahun_ajaran' => \App\Models\PengaturanSitus::get('yayasan_tahun_ajaran', date('Y') . '/' . (date('Y') + 1)),
            'yayasan_kepala' => \App\Models\PengaturanSitus::get('yayasan_kepala', ''),
            'yayasan_nip_kepala' => \App\Models\PengaturanSitus::get('yayasan_nip_kepala', ''),
        ];

        $pdf = Pdf::loadView('student.kartu-pdf', [
            'pendaftaran' => $pendaftaran,
            'user' => $pendaftaran->user,
            'info' => $info,
            'tanggalCetak' => now()->isoFormat('D MMMM Y'),
            'foto_base64' => $this->getFotoBase64($pendaftaran),
        ])
        ->setPaper([0, 0, 297.64, 439.37], 'portrait') // ukuran custom yang sudah kita pakai
        ->setOption('margin_top', 0)
        ->setOption('margin_bottom', 0)
        ->setOption('margin_left', 0)
        ->setOption('margin_right', 0)
        ->setOption('isHtml5ParserEnabled', true)
        ->setOption('dpi', 150);

        $filename = 'kartu-ujian-' . $pendaftaran->nomor_pendaftaran . '.pdf';

        return $pdf->download($filename);
    }

    // Helper: ambil logo base64
    private function getLogoBase64(): ?string
    {
        try {
            $path = \App\Models\PengaturanSitus::get('header_logo');
            if (!$path) {
                $fallback = public_path('images/logo.png');
                return file_exists($fallback) ? 'data:image/png;base64,' . base64_encode(file_get_contents($fallback)) : null;
            }
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                $content = @file_get_contents($path);
                if ($content !== false) {
                    $mime = 'image/png';
                    if (str_contains($path, '.jpg') || str_contains($path, '.jpeg')) $mime = 'image/jpeg';
                    elseif (str_contains($path, '.webp')) $mime = 'image/webp';
                    return 'data:' . $mime . ';base64,' . base64_encode($content);
                }
            }
            if (Storage::disk('public')->exists($path)) {
                return $this->compressImageToBase64(storage_path('app/public/' . $path));
            }
            if (file_exists(public_path($path))) {
                return $this->compressImageToBase64(public_path($path));
            }
        } catch (\Exception $e) { \Log::error('Error logo: ' . $e->getMessage()); }

        $fallback = public_path('images/logo.png');
        return file_exists($fallback) ? 'data:image/png;base64,' . base64_encode(file_get_contents($fallback)) : null;
    }

    // Helper: ambil foto base64
    private function getFotoBase64($pendaftaran): ?string
    {
        $foto = $pendaftaran->berkas->firstWhere('jenis', 'foto');
        if (!$foto || !Storage::disk('public')->exists($foto->file_path)) return null;
        try {
            return $this->compressImageToBase64(storage_path('app/public/' . $foto->file_path), 400);
        } catch (\Exception $e) { return null; }
    }

    // Helper: kompres gambar ke base64
    private function compressImageToBase64($filePath, $maxWidth = 300)
    {
        $imageInfo = @getimagesize($filePath);
        if (!$imageInfo) return null;
        $mime = $imageInfo['mime'];
        $image = null;
        switch ($mime) {
            case 'image/jpeg': case 'image/jpg': $image = @imagecreatefromjpeg($filePath); break;
            case 'image/png': $image = @imagecreatefrompng($filePath); break;
            case 'image/webp': $image = @imagecreatefromwebp($filePath); break;
            default: return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($filePath));
        }
        if (!$image) return null;
        $width = imagesx($image); $height = imagesy($image);
        if ($width > $maxWidth) { $newWidth = $maxWidth; $newHeight = floor($height * ($maxWidth / $width)); }
        else { $newWidth = $width; $newHeight = $height; }
        $tmp = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($tmp, 255, 255, 255);
        imagefill($tmp, 0, 0, $white);
        imagecopyresampled($tmp, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);
        ob_start(); imagejpeg($tmp, null, 85); $imageData = ob_get_clean(); imagedestroy($tmp);
        return 'data:image/jpeg;base64,' . base64_encode($imageData);
    }
}