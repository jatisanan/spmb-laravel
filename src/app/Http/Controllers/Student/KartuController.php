<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\PengaturanSitus;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class KartuController extends Controller
{
    /**
     * Halaman Preview Kartu Ujian (Ringan, tanpa render PDF)
     */
    public function index()
    {
        $user = Auth::user();
        $pendaftaran = $user->pendaftaran()->with(['jenjang', 'gelombang', 'berkas'])->first();

        if (!$pendaftaran) {
            return redirect()->route('student.dashboard')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        if (!in_array($pendaftaran->status_ujian, ['Terjadwal', 'Sudah Ujian'])) {
            return redirect()->route('student.dashboard')->with('error', 'Kartu ujian belum tersedia. Tunggu jadwal dari admin.');
        }

        // Ambil informasi header untuk preview
        $info = [
            'header_name' => PengaturanSitus::get('header_name', 'Jati Sanan'),
            'yayasan_nama' => PengaturanSitus::get('yayasan_nama', 'Yayasan Pendidikan dan Dakwah Jati Sanan'),
            'yayasan_tahun_ajaran' => PengaturanSitus::get('yayasan_tahun_ajaran', date('Y') . '/' . (date('Y') + 1)),
            'header_logo_url' => PengaturanSitus::getImage('header_logo', 'images/logo.png'),
        ];

        // Ambil foto siswa (URL biasa untuk tag <img> di HTML)
        $foto = $pendaftaran->berkas->firstWhere('jenis', 'foto');
        $fotoUrl = $foto ? asset('storage/' . $foto->file_path) : null;

        return view('student.kartu-preview', compact('pendaftaran', 'user', 'info', 'fotoUrl'));
    }

    /**
     * Proses Download PDF (Berat, dijalankan hanya saat tombol diklik)
     */
    public function download()
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        $user = Auth::user();
        $pendaftaran = $user->pendaftaran;

        if (!$pendaftaran || !in_array($pendaftaran->status_ujian, ['Terjadwal', 'Sudah Ujian'])) {
            return back()->with('error', 'Kartu ujian belum tersedia.');
        }

        $pendaftaran->load(['jenjang', 'gelombang', 'berkas']);

        $info = [
            'header_kicker' => PengaturanSitus::get('header_kicker', 'Pondok Pesantren'),
            'header_name' => PengaturanSitus::get('header_name', 'Jati Sanan'),
            'logo_base64' => $this->getLogoBase64(),
            'yayasan_nama' => PengaturanSitus::get('yayasan_nama', 'Yayasan Pendidikan dan Dakwah Jati Sanan'),
            'yayasan_singkat' => PengaturanSitus::get('yayasan_singkat', 'LPD Jati Sanan'),
            'yayasan_alamat' => PengaturanSitus::get('yayasan_alamat', ''),
            'yayasan_kota' => PengaturanSitus::get('yayasan_kota', ''),
            'yayasan_telp' => PengaturanSitus::get('yayasan_telp', ''),
            'yayasan_email' => PengaturanSitus::get('yayasan_email', ''),
            'yayasan_website' => PengaturanSitus::get('yayasan_website', ''),
            'yayasan_tahun_ajaran' => PengaturanSitus::get('yayasan_tahun_ajaran', date('Y') . '/' . (date('Y') + 1)),
            'yayasan_kepala' => PengaturanSitus::get('yayasan_kepala', ''),
            'yayasan_nip_kepala' => PengaturanSitus::get('yayasan_nip_kepala', ''),
        ];

        $pdf = Pdf::loadView('student.kartu-pdf', [
            'pendaftaran' => $pendaftaran,
            'user' => $user,
            'info' => $info,
            'tanggalCetak' => now()->isoFormat('D MMMM Y'),
            'foto_base64' => $this->getFotoBase64($pendaftaran),
        ])
        // ==========================================
        // CUSTOM SIZE: LEBAR A6, TINGGI DITAMBAH
        // ==========================================
        // Rumus: 1 mm = 2.83465 pt
        // Lebar A6  = 105 mm -> 297.64 pt
        // Tinggi A6 = 148 mm -> 419.53 pt
        // Kita ubah tingginya jadi 155 mm -> 439.37 pt (atau 160 mm -> 453.54 pt)
        
        // Format array: [0, 0, Lebar, Tinggi]
        ->setPaper([0, 0, 297.64, 439.37], 'portrait') // 105mm x 155mm
        ->setOption('margin_top', 0)
        ->setOption('margin_bottom', 0)
        ->setOption('margin_left', 0)
        ->setOption('margin_right', 0)
        ->setOption('isHtml5ParserEnabled', true)
        ->setOption('dpi', 150);

        $filename = 'kartu-ujian-' . $pendaftaran->nomor_pendaftaran . '.pdf';

        return $pdf->download($filename);
    }

    private function getLogoBase64(): ?string
    {
        try {
            $path = PengaturanSitus::get('header_logo');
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

    private function getFotoBase64($pendaftaran): ?string
    {
        $foto = $pendaftaran->berkas->firstWhere('jenis', 'foto');
        if (!$foto || !Storage::disk('public')->exists($foto->file_path)) return null;
        try {
            return $this->compressImageToBase64(storage_path('app/public/' . $foto->file_path), 400);
        } catch (\Exception $e) { return null; }
    }

    private function compressImageToBase64($filePath, $maxWidth = 300)
    {
        $imageInfo = @getimagesize($filePath);
        if (!$imageInfo) return null;
        $mime = $imageInfo['mime'];
        $image = null;

        switch ($mime) {
            case 'image/jpeg':
            case 'image/jpg':
                $image = @imagecreatefromjpeg($filePath);
                break;
            case 'image/png':
                $image = @imagecreatefrompng($filePath);
                break;
            case 'image/webp':
                $image = @imagecreatefromwebp($filePath);
                break;
            default:
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($filePath));
        }
        if (!$image) return null;

        $width = imagesx($image);
        $height = imagesy($image);

        // Hitung ukuran baru jika melebihi maxWidth
        if ($width > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = floor($height * ($maxWidth / $width));
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }

        // Selalu buat kanvas baru dengan latar belakang PUTIH SOLID
        // agar PNG/WebP transparan tidak berubah hitam saat disimpan ke JPEG
        $tmp = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($tmp, 255, 255, 255);
        imagefill($tmp, 0, 0, $white);

        imagecopyresampled($tmp, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);

        ob_start();
        imagejpeg($tmp, null, 85);
        $imageData = ob_get_clean();
        imagedestroy($tmp);

        return 'data:image/jpeg;base64,' . base64_encode($imageData);
    }
}