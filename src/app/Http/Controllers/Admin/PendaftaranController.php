<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jenjang;
use App\Models\Pendaftaran;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PendaftaranController extends Controller
{
    public function index(Request $request)
    {
        // 'berkas' ditambahkan agar kolom foto di tabel tidak N+1
        $baseQuery = Pendaftaran::with(['jenjang', 'gelombang', 'pembayaran', 'berkas']);

        if ($request->filled('q')) {
            $baseQuery->search($request->q);
        }
        if ($request->filled('status_verifikasi')) {
            $baseQuery->where('status_verifikasi', $request->status_verifikasi);
        }
        if ($request->filled('status_kelulusan')) {
            $baseQuery->where('status_kelulusan', $request->status_kelulusan);
        }

        $jenjangs = Jenjang::orderByRaw("
            CASE
                WHEN LOWER(nama) LIKE '%smp%' THEN 1
                WHEN LOWER(nama) LIKE '%sma%' THEN 2
                ELSE 3
            END
        ")->get();

        // Kalau filter jenjang dipilih, hanya proses jenjang itu
        $targetJenjangs = $request->filled('jenjang_id')
            ? $jenjangs->where('id', $request->jenjang_id)
            : $jenjangs;

        // Ambil nilai per_page dari request, default 10, dan batasi hanya nilai yang diizinkan
        $perPage = (int) $request->input('per_page', 10);
        // Batasi hanya angka positif yang masuk akal (misal maks 500 agar server tidak berat)
        if ($perPage < 1 || $perPage > 500) { 
            $perPage = 10;
        }


        $paginated = [];
        foreach ($targetJenjangs as $j) {
            $paginated[$j->id] = [
                'jenjang' => $j,
                'items' => (clone $baseQuery)
                    ->where('jenjang_id', $j->id)
                    ->orderByDesc('nomor_pendaftaran')
                    ->paginate($perPage, ['*'], 'page_' . $j->id) // <-- Gunakan $perPage
                    ->withQueryString(),
            ];
        }

        // ============================================
        // STATS + BREAKDOWN DEMOGRAFI PER JENJANG
        // ============================================
        $smpIds = $jenjangs->filter(fn($j) => str_contains(strtolower($j->nama), 'smp'))->pluck('id');
        $smaIds = $jenjangs->filter(fn($j) => str_contains(strtolower($j->nama), 'sma'))->pluck('id');

        // Helper: hitung total + L + P untuk sekumpulan jenjang_id
        $demo = function ($ids) {
            $base = Pendaftaran::whereIn('jenjang_id', $ids);
            return [
                'total'     => (clone $base)->count(),
                'laki'      => (clone $base)->where('jenis_kelamin', 'Laki-laki')->count(),
                'perempuan' => (clone $base)->where('jenis_kelamin', 'Perempuan')->count(),
            ];
        };

        // Helper: hitung berdasarkan status tertentu (opsional filter status)
        $demoByStatus = function ($ids, $column, $value) {
            $base = Pendaftaran::whereIn('jenjang_id', $ids)->where($column, $value);
            return [
                'total'     => (clone $base)->count(),
                'laki'      => (clone $base)->where('jenis_kelamin', 'Laki-laki')->count(),
                'perempuan' => (clone $base)->where('jenis_kelamin', 'Perempuan')->count(),
            ];
        };

        $breakdown = [
            'total' => [
                'smp' => $demo($smpIds),
                'sma' => $demo($smaIds),
            ],
            'verifikasi_terverifikasi' => [
                'smp' => $demoByStatus($smpIds, 'status_verifikasi', 'Terverifikasi'),
                'sma' => $demoByStatus($smaIds, 'status_verifikasi', 'Terverifikasi'),
            ],
            'verifikasi_menunggu' => [
                'smp' => $demoByStatus($smpIds, 'status_verifikasi', 'Menunggu Verifikasi'),
                'sma' => $demoByStatus($smaIds, 'status_verifikasi', 'Menunggu Verifikasi'),
            ],
            'lulus' => [
                'smp' => $demoByStatus($smpIds, 'status_kelulusan', 'Lulus'),
                'sma' => $demoByStatus($smaIds, 'status_kelulusan', 'Lulus'),
            ],
        ];

        $stats = [
            'total'               => Pendaftaran::count(),
            'menunggu_verifikasi' => Pendaftaran::where('status_verifikasi', 'Menunggu Verifikasi')->count(),
            'terverifikasi'       => Pendaftaran::where('status_verifikasi', 'Terverifikasi')->count(),
            'lulus'               => Pendaftaran::where('status_kelulusan', 'Lulus')->count(),
            'breakdown'           => $breakdown,
        ];

        return view('admin.pendaftaran.index', compact('paginated', 'jenjangs', 'stats', 'perPage'));
    }

    // ============================================
    // SHOW — detail PENDAFTARAN
    // ============================================
    public function show(Pendaftaran $pendaftaran)
    {
        $pendaftaran->load(['jenjang', 'gelombang', 'pembayaran.verifier', 'berkas']);

        if (!$pendaftaran->pembayaran) {
            $jumlah = $pendaftaran->gelombang?->biaya ?? 0;
            Pembayaran::create([
                'pendaftaran_id' => $pendaftaran->id,
                'jumlah'         => $jumlah,
                'status'         => 'Belum Bayar',
            ]);
            $pendaftaran->refresh();
            $pendaftaran->load(['pembayaran.verifier']);
        }

        return view('admin.pendaftaran.show', compact('pendaftaran'));
    }

    // ============================================
    // UPDATE VERIFIKASI
    // Guard: Pembayaran harus Terverifikasi dulu
    // ============================================
    public function updateVerifikasi(Request $request, Pendaftaran $pendaftaran)
    {
        $statusPembayaran = $pendaftaran->pembayaran?->status ?? 'Belum Bayar';

        if ($statusPembayaran !== 'Terverifikasi') {
            $msg = 'Verifikasi pendaftaran belum bisa dilakukan. Pembayaran belum Terverifikasi (Status Pembayaran: ' . $statusPembayaran . ').';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $request->validate([
            'status_verifikasi' => 'required|in:Menunggu Verifikasi,Terverifikasi,Perlu Perbaikan',
            'catatan_verifikasi' => 'nullable|string|max:500',
        ]);

        $pendaftaran->update([
            'status_verifikasi' => $request->status_verifikasi,
            'catatan_verifikasi' => $request->catatan_verifikasi,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status verifikasi berhasil diupdate.',
                'data' => $this->rowData($pendaftaran),
            ]);
        }

        return back()->with('success', 'Status verifikasi berhasil diupdate.');
    }

    // ============================================
    // UPDATE UJIAN (guard: harus Terverifikasi)
    // ============================================
    public function updateUjian(Request $request, Pendaftaran $pendaftaran)
    {
        if ($pendaftaran->status_verifikasi !== 'Terverifikasi') {
            $msg = 'Ujian tidak bisa dijadwalkan. Verifikasi berkas terlebih dahulu (Status: ' . $pendaftaran->status_verifikasi . ').';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $request->validate([
            'status_ujian' => 'required|in:Belum Dijadwalkan,Terjadwal,Sudah Ujian',
            'tanggal_ujian' => 'nullable|date',
            'nilai_ujian' => 'nullable|string|max:20',
        ]);

        $pendaftaran->update([
            'status_ujian' => $request->status_ujian,
            'tanggal_ujian' => $request->tanggal_ujian,
            'nilai_ujian' => $request->nilai_ujian,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data ujian berhasil diupdate.',
                'data' => $this->rowData($pendaftaran),
            ]);
        }

        return back()->with('success', 'Data ujian berhasil diupdate.');
    }

    // ============================================
    // UPDATE KELULUSAN (guard: harus Sudah Ujian)
    // ============================================
    public function updateKelulusan(Request $request, Pendaftaran $pendaftaran)
    {
        if ($pendaftaran->status_ujian !== 'Sudah Ujian') {
            $msg = 'Kelulusan belum bisa diubah. Pendaftar harus menyelesaikan ujian terlebih dahulu (Status Ujian: ' . $pendaftaran->status_ujian . ').';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $request->validate([
            'status_kelulusan' => 'required|in:Menunggu Hasil,Lulus,Tidak Lulus',
        ]);

        $pendaftaran->update([
            'status_kelulusan' => $request->status_kelulusan,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status kelulusan berhasil diupdate.',
                'data' => $this->rowData($pendaftaran),
            ]);
        }

        return back()->with('success', 'Status kelulusan berhasil diupdate.');
    }

    // ============================================
    // UPDATE DAFTAR ULANG (guard: harus Lulus)
    // ============================================
    public function updateDaftarUlang(Request $request, Pendaftaran $pendaftaran)
    {
        if ($pendaftaran->status_kelulusan !== 'Lulus') {
            $msg = 'Daftar ulang belum bisa diubah. Pendaftar harus dinyatakan LULUS terlebih dahulu (Status Kelulusan: ' . $pendaftaran->status_kelulusan . ').';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $request->validate([
            'status_daftar_ulang' => 'required|in:Belum Dibuka,Sudah Daftar Ulang,Belum Daftar Ulang',
            'tanggal_daftar_ulang' => 'nullable|date',
            'link_daftar_ulang' => 'nullable|url|max:500',
        ], [
            'link_daftar_ulang.url' => 'Link harus berupa URL yang valid (contoh: https://...).',
        ]);

        $pendaftaran->update([
            'status_daftar_ulang' => $request->status_daftar_ulang,
            'tanggal_daftar_ulang' => $request->tanggal_daftar_ulang,
            'link_daftar_ulang' => $request->link_daftar_ulang,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status daftar ulang berhasil diupdate.',
                'data' => $this->rowData($pendaftaran),
            ]);
        }

        return back()->with('success', 'Status daftar ulang berhasil diupdate.');
    }

    /**
     * Data ringkas untuk update baris tabel via AJAX.
     */
    private function rowData(Pendaftaran $p): array
    {
        return [
            'id' => $p->id,
            'status_verifikasi' => $p->status_verifikasi,
            'status_ujian' => $p->status_ujian,
            'status_kelulusan' => $p->status_kelulusan,
            'status_daftar_ulang' => $p->status_daftar_ulang,
            'nilai_ujian' => $p->nilai_ujian,
            'status_pembayaran' => $p->pembayaran?->status ?? 'Belum Bayar',
        ];
    }

    public function destroy(Pendaftaran $pendaftaran)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Hapus pendaftaran hanya bisa dilakukan oleh Super Admin.');
        }

        $nomor = $pendaftaran->nomor_pendaftaran;
        $pendaftaran->delete();

        return redirect()
            ->route('admin.pendaftaran.index')
            ->with('success', "Pendaftaran {$nomor} berhasil dihapus.");
    }

    public function export(Request $request): StreamedResponse
    {
        $query = Pendaftaran::with(['jenjang', 'gelombang', 'pembayaran.verifier']);

        if ($request->filled('q')) $query->search($request->q);
        if ($request->filled('jenjang_id')) $query->where('jenjang_id', $request->jenjang_id);
        if ($request->filled('status_verifikasi')) $query->where('status_verifikasi', $request->status_verifikasi);
        if ($request->filled('status_kelulusan')) $query->where('status_kelulusan', $request->status_kelulusan);

        $data = $query->latest()->get();

        $filename = 'pendaftar-SPMB-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'Tanggal Daftar', 'Nomor Pendaftaran', 'NISN', 'Nama Lengkap',
                'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Asal Sekolah',
                'Jenjang', 'Gelombang', 'Nama Ayah', 'Nama Ibu', 'Nama Wali',
                'No WhatsApp', 'Email', 'Alamat',
                'Status Pembayaran', 'Jumlah Tagihan', 'Metode Pembayaran',
                'Bukti Bayar', 'Tanggal Upload Bukti', 'Diverifikasi Oleh',
                'Tanggal Verifikasi', 'Catatan Admin Pembayaran',
                'Status Verifikasi', 'Status Ujian', 'Tanggal Ujian', 'Nilai Ujian',
                'Status Kelulusan', 'Status Daftar Ulang', 'Tanggal Daftar Ulang',
            ]);

            foreach ($data as $p) {
                $bayar  = $p->pembayaran;
                $jumlah = $bayar?->jumlah ?? $p->gelombang?->biaya ?? 0;

                $clean = fn ($v) => $v === null
                    ? ''
                    : str_replace(["\r\n", "\r", "\n"], ' ', (string) $v);

                $asText = fn ($v) => '="' . str_replace('"', '""', (string) $v) . '"';

                $metodeLabel = (string) ($bayar?->metode_label ?? '-');
                $metodeLabel = str_replace(['—', '–', '−'], '-', $metodeLabel);
                if (trim($metodeLabel) === '') $metodeLabel = '-';

                fputcsv($out, [
                    $p->created_at->format('Y-m-d H:i'),
                    $asText($p->nomor_pendaftaran),
                    $asText($p->nisn),
                    $p->nama_lengkap,
                    $p->jenis_kelamin,
                    $p->tempat_lahir,
                    $p->tanggal_lahir?->format('Y-m-d'),
                    $p->asal_sekolah,
                    $p->jenjang->nama,
                    $p->gelombang?->nama ?? '-',
                    $clean($p->nama_ayah),
                    $clean($p->nama_ibu),
                    $clean($p->nama_wali),
                    $asText($p->no_whatsapp),
                    $p->email,
                    $clean($p->alamat),
                    $bayar?->status ?? 'Belum Bayar',
                    $jumlah,
                    $metodeLabel,
                    $bayar?->bukti_path ? asset('storage/' . $bayar->bukti_path) : '-',
                    $bayar?->uploaded_at?->format('Y-m-d H:i') ?? '-',
                    $bayar?->verifier?->name ?? '-',
                    $bayar?->verified_at?->format('Y-m-d H:i') ?? '-',
                    $clean($bayar?->catatan_admin),
                    $p->status_verifikasi,
                    $p->status_ujian,
                    $p->tanggal_ujian?->format('Y-m-d') ?? '-',
                    $p->nilai_ujian ?? '-',
                    $p->status_kelulusan,
                    $p->status_daftar_ulang,
                    $p->tanggal_daftar_ulang?->format('Y-m-d') ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function edit(Pendaftaran $pendaftaran)
    {
        $pendaftaran->load(['jenjang', 'gelombang', 'berkas', 'pembayaran']);

        $jenjangs = Jenjang::with(['gelombang' => function ($q) {
            $q->where('aktif', true)->orderBy('tanggal_mulai');
        }])->where('aktif', true)->get();

        return view('admin.pendaftaran.edit', compact('pendaftaran', 'jenjangs'));
    }

    public function update(Request $request, Pendaftaran $pendaftaran)
    {
        $isSuperAdmin = auth()->user()->isSuperAdmin();

        $rules = [
            'nama_lengkap'  => 'required|string|max:100',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'nisn'          => 'required|string|size:10|unique:pendaftarans,nisn,' . $pendaftaran->id,
            'tempat_lahir'  => 'required|string|max:100',
            'asal_sekolah'  => 'required|string|max:150',
            'jenjang_id'    => 'required|exists:jenjangs,id',
            'gelombang_id'  => 'required|exists:gelombang_pendaftarans,id',
            'nama_ayah'     => 'required|string|max:100',
            'nama_ibu'      => 'required|string|max:100',
            'nama_wali'     => 'nullable|string|max:100',
            'no_whatsapp'   => 'required|string|max:20',
            'alamat'        => 'required|string|max:500',
        ];

        if ($isSuperAdmin) {
            $rules['nomor_pendaftaran'] = [
                'required', 'string', 'max:50',
                'regex:/^SPMB-\d{4}-[A-Z]+-\d{4}$/',
                'unique:pendaftarans,nomor_pendaftaran,' . $pendaftaran->id,
            ];
            $rules['tanggal_lahir'] = 'required|date';

            $userId = $pendaftaran->user_id;
            $rules['email'] = $userId
                ? 'required|email|max:150|unique:users,email,' . $userId
                : 'required|email|max:150|unique:users,email';
        }

        $messages = [
            'nomor_pendaftaran.regex' => 'Format nomor harus: SPMB-YYYY-KODE-0001 (contoh: SPMB-2026-SMP-0001).',
        ];

        $validated = $request->validate($rules, $messages);

        $pendaftaran->update($validated);

        if ($isSuperAdmin && $request->filled('email') && $pendaftaran->user) {
            $pendaftaran->user->update(['email' => $request->email]);
        }

        return redirect()
            ->route('admin.pendaftaran.show', $pendaftaran)
            ->with('success', 'Data pendaftar berhasil diupdate.');
    }
}