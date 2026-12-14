<?php

use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\CbtUjianController; 
use Illuminate\Support\Facades\Route;

// ============ PUBLIK ============
Route::get('/', [WelcomeController::class, 'index'])->name('landing');
Route::get('/pengumuman', [\App\Http\Controllers\PengumumanPublikController::class, 'index'])->name('pengumuman.index');
Route::get('/pengumuman/{pengumuman}', [\App\Http\Controllers\PengumumanPublikController::class, 'show'])->name('pengumuman.show');

// Pendaftaran — 2 endpoint dengan throttle
Route::post('/daftar/validasi', [PendaftaranController::class, 'validasi'])
    ->middleware('throttle:10,1')
    ->name('daftar.validasi');

Route::post('/daftar', [PendaftaranController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('daftar.store');

Route::post('/cek-status', [PendaftaranController::class, 'cekStatus'])
    ->middleware('throttle:20,1')
    ->name('cek-status');

Route::get('/gelombang/{jenjangId}', [PendaftaranController::class, 'getGelombang'])
    ->name('gelombang.by-jenjang');

// ============ SETELAH LOGIN ============
Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->canAccessAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('student.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ============ ADMIN ============
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

        // ---------- Pendaftaran ----------
        Route::get('/pendaftaran', [\App\Http\Controllers\Admin\PendaftaranController::class, 'index'])->name('pendaftaran.index');
        Route::get('/pendaftaran/export', [\App\Http\Controllers\Admin\PendaftaranController::class, 'export'])->name('pendaftaran.export');
        Route::get('/pendaftaran/{pendaftaran}/download-kartu', [\App\Http\Controllers\Admin\PendaftaranController::class, 'downloadKartu'])->name('pendaftaran.download-kartu');
        Route::get('/pendaftaran/{pendaftaran}', [\App\Http\Controllers\Admin\PendaftaranController::class, 'show'])->name('pendaftaran.show');
        Route::get('/pendaftaran/{pendaftaran}/edit', [\App\Http\Controllers\Admin\PendaftaranController::class, 'edit'])->name('pendaftaran.edit');
        Route::patch('/pendaftaran/{pendaftaran}', [\App\Http\Controllers\Admin\PendaftaranController::class, 'update'])->name('pendaftaran.update');
        Route::patch('/pendaftaran/{pendaftaran}/verifikasi', [\App\Http\Controllers\Admin\PendaftaranController::class, 'updateVerifikasi'])->name('pendaftaran.verifikasi');
        Route::patch('/pendaftaran/{pendaftaran}/ujian', [\App\Http\Controllers\Admin\PendaftaranController::class, 'updateUjian'])->name('pendaftaran.ujian');
        Route::patch('/pendaftaran/{pendaftaran}/kelulusan', [\App\Http\Controllers\Admin\PendaftaranController::class, 'updateKelulusan'])->name('pendaftaran.kelulusan');
        Route::patch('/pendaftaran/{pendaftaran}/daftar-ulang', [\App\Http\Controllers\Admin\PendaftaranController::class, 'updateDaftarUlang'])->name('pendaftaran.daftar-ulang');
        Route::delete('/pendaftaran/{pendaftaran}', [\App\Http\Controllers\Admin\PendaftaranController::class, 'destroy'])->name('pendaftaran.destroy');

        // ---------- Berkas Pendaftaran (Admin) ----------
        Route::post('/pendaftaran/{pendaftaran}/berkas', [\App\Http\Controllers\Admin\PendaftaranController::class, 'storeBerkas'])->name('pendaftaran.berkas.store');
        Route::patch('/pendaftaran/{pendaftaran}/berkas/{berkas}', [\App\Http\Controllers\Admin\PendaftaranController::class, 'updateBerkas'])->name('pendaftaran.berkas.update');
        Route::delete('/pendaftaran/{pendaftaran}/berkas/{berkas}', [\App\Http\Controllers\Admin\PendaftaranController::class, 'destroyBerkas'])->name('pendaftaran.berkas.destroy');

        // ---------- Jenjang ----------
        Route::get('/jenjang', [\App\Http\Controllers\Admin\JenjangController::class, 'index'])->name('jenjang.index');
        Route::get('/jenjang/{jenjang}/edit', [\App\Http\Controllers\Admin\JenjangController::class, 'edit'])->name('jenjang.edit');
        Route::patch('/jenjang/{jenjang}', [\App\Http\Controllers\Admin\JenjangController::class, 'update'])->name('jenjang.update');
        Route::patch('/jenjang/{jenjang}/toggle', [\App\Http\Controllers\Admin\JenjangController::class, 'toggle'])->name('jenjang.toggle');

        // ---------- Gelombang ----------
        Route::post('/jenjang/{jenjang}/gelombang', [\App\Http\Controllers\Admin\GelombangController::class, 'store'])->name('gelombang.store');
        Route::patch('/gelombang/{gelombang}', [\App\Http\Controllers\Admin\GelombangController::class, 'update'])->name('gelombang.update');
        Route::patch('/gelombang/{gelombang}/toggle', [\App\Http\Controllers\Admin\GelombangController::class, 'toggle'])->name('gelombang.toggle');
        Route::delete('/gelombang/{gelombang}', [\App\Http\Controllers\Admin\GelombangController::class, 'destroy'])->name('gelombang.destroy');

        // ---------- Pengaturan Situs ----------
        Route::get('/pengaturan', [\App\Http\Controllers\Admin\PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::post('/pengaturan', [\App\Http\Controllers\Admin\PengaturanController::class, 'update'])->name('pengaturan.update');

        // ---------- Pengumuman ----------
        Route::get('/pengumuman', [\App\Http\Controllers\Admin\PengumumanController::class, 'index'])->name('pengumuman.index');
        Route::post('/pengumuman', [\App\Http\Controllers\Admin\PengumumanController::class, 'store'])->name('pengumuman.store');
        Route::patch('/pengumuman/{pengumuman}', [\App\Http\Controllers\Admin\PengumumanController::class, 'update'])->name('pengumuman.update');
        Route::patch('/pengumuman/{pengumuman}/toggle', [\App\Http\Controllers\Admin\PengumumanController::class, 'toggle'])->name('pengumuman.toggle');
        Route::delete('/pengumuman/{pengumuman}', [\App\Http\Controllers\Admin\PengumumanController::class, 'destroy'])->name('pengumuman.destroy');

        // ---------- Pengguna ----------
        Route::get('/pengguna', [\App\Http\Controllers\Admin\PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [\App\Http\Controllers\Admin\PenggunaController::class, 'store'])->name('pengguna.store');
        Route::get('/pengguna/{pengguna}', [\App\Http\Controllers\Admin\PenggunaController::class, 'show'])->name('pengguna.show');
        Route::patch('/pengguna/{pengguna}', [\App\Http\Controllers\Admin\PenggunaController::class, 'update'])->name('pengguna.update');
        Route::patch('/pengguna/{pengguna}/reset-password', [\App\Http\Controllers\Admin\PenggunaController::class, 'resetPassword'])->name('pengguna.reset-password');
        Route::patch('/pengguna/{pengguna}/toggle', [\App\Http\Controllers\Admin\PenggunaController::class, 'toggle'])->name('pengguna.toggle');
        Route::delete('/pengguna/{pengguna}', [\App\Http\Controllers\Admin\PenggunaController::class, 'destroy'])->name('pengguna.destroy');

        // ---------- Pembayaran ----------
        Route::get('/pembayaran', [\App\Http\Controllers\Admin\PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('/pembayaran/{pendaftaran}', [\App\Http\Controllers\Admin\PembayaranController::class, 'show'])->name('pembayaran.show');
        Route::patch('/pembayaran/{pembayaran}/verifikasi', [\App\Http\Controllers\Admin\PembayaranController::class, 'verifikasi'])->name('pembayaran.verifikasi');

        // ---------- Ujian CBT (Paket & Bank Soal) ----------
        Route::get('/cbt', [\App\Http\Controllers\Admin\UjianPaketController::class, 'index'])->name('cbt.index');
        Route::post('/cbt/paket', [\App\Http\Controllers\Admin\UjianPaketController::class, 'storePaket'])->name('cbt.paket.store');
        Route::patch('/cbt/paket/{paket}', [\App\Http\Controllers\Admin\UjianPaketController::class, 'updatePaket'])->name('cbt.paket.update');
        Route::patch('/cbt/paket/{paket}/pengaturan', [\App\Http\Controllers\Admin\UjianPaketController::class, 'updatePengaturan'])->name('cbt.paket.pengaturan');
        Route::patch('/cbt/paket/{paket}/toggle', [\App\Http\Controllers\Admin\UjianPaketController::class, 'togglePaket'])->name('cbt.paket.toggle');
        Route::delete('/cbt/paket/{paket}', [\App\Http\Controllers\Admin\UjianPaketController::class, 'destroyPaket'])->name('cbt.paket.destroy');
        Route::get('/cbt/paket/{paket}/preview', [\App\Http\Controllers\Admin\UjianPaketController::class, 'preview'])->name('cbt.paket.preview');

        // ---------- Hasil & Rekap Ujian CBT ----------
        Route::get('/cbt/hasil', [\App\Http\Controllers\Admin\UjianHasilController::class, 'index'])->name('cbt.hasil.index');
        Route::get('/cbt/hasil/export', [\App\Http\Controllers\Admin\UjianHasilController::class, 'export'])->name('cbt.hasil.export');
        Route::get('/cbt/hasil/{pendaftaran}', [\App\Http\Controllers\Admin\UjianHasilController::class, 'show'])->name('cbt.hasil.show');
        Route::post('/cbt/hasil/{sesi}/nilai-uraian', [\App\Http\Controllers\Admin\UjianHasilController::class, 'simpanNilaiUraian'])->name('cbt.hasil.simpan-nilai-uraian');
        Route::delete('/cbt/hasil/{sesi}/reset', [\App\Http\Controllers\Admin\UjianHasilController::class, 'reset'])->name('cbt.hasil.reset');
        Route::post('/cbt/hasil/{pendaftaran}/nilai-eksternal', [\App\Http\Controllers\Admin\UjianHasilController::class, 'simpanNilaiEksternal'])->name('cbt.hasil.simpan-nilai-eksternal');
        Route::delete('/cbt/hasil/reset-eksternal/{pendaftaran}', [\App\Http\Controllers\Admin\UjianHasilController::class, 'resetEksternal'])->name('cbt.hasil.reset-eksternal');

        // ---------- Manajemen Soal (Pilihan Ganda Standar) ----------
        Route::get('/cbt/paket/{paket}/soal', [\App\Http\Controllers\Admin\UjianPaketController::class, 'showSoal'])->name('cbt.soal.index');
        Route::post('/cbt/paket/{paket}/soal', [\App\Http\Controllers\Admin\Cbt\SoalPilihanGandaController::class, 'store'])->name('cbt.soal.store');
        Route::patch('/cbt/soal/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalPilihanGandaController::class, 'update'])->name('cbt.soal.update');
        Route::delete('/cbt/soal/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalPilihanGandaController::class, 'destroy'])->name('cbt.soal.destroy');

        // ---------- Manajemen Soal (Benar / Salah) ----------
        Route::post('/cbt/paket/{paket}/soal/benar-salah', [\App\Http\Controllers\Admin\Cbt\SoalBenarSalahController::class, 'store'])->name('cbt.soal.benar-salah.store');
        Route::patch('/cbt/soal/benar-salah/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalBenarSalahController::class, 'update'])->name('cbt.soal.benar-salah.update');
        Route::delete('/cbt/soal/benar-salah/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalBenarSalahController::class, 'destroy'])->name('cbt.soal.benar-salah.destroy');

        // ---------- Manajemen Soal (PG Kompleks) ----------
        Route::post('/cbt/paket/{paket}/soal/pg-kompleks', [\App\Http\Controllers\Admin\Cbt\SoalPgKompleksController::class, 'store'])->name('cbt.soal.pg-kompleks.store');
        Route::patch('/cbt/soal/pg-kompleks/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalPgKompleksController::class, 'update'])->name('cbt.soal.pg-kompleks.update');
        Route::delete('/cbt/soal/pg-kompleks/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalPgKompleksController::class, 'destroy'])->name('cbt.soal.pg-kompleks.destroy');

        // ---------- Manajemen Soal (Uraian) ----------
        Route::prefix('cbt/paket/{paket}/soal-uraian')->name('cbt.soal.uraian.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\Cbt\SoalUraianController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Admin\Cbt\SoalUraianController::class, 'store'])->name('store');
            Route::patch('/{soalUraian}', [\App\Http\Controllers\Admin\Cbt\SoalUraianController::class, 'update'])->name('update');
            Route::delete('/{soalUraian}', [\App\Http\Controllers\Admin\Cbt\SoalUraianController::class, 'destroy'])->name('destroy');
        });

        // ---------- Manajemen Soal (Angket) ----------
        Route::post('/cbt/paket/{paket}/soal/angket', [\App\Http\Controllers\Admin\Cbt\SoalAngketController::class, 'store'])->name('cbt.soal.angket.store');
        Route::patch('/cbt/soal/angket/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalAngketController::class, 'update'])->name('cbt.soal.angket.update');
        Route::delete('/cbt/soal/angket/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalAngketController::class, 'destroy'])->name('cbt.soal.angket.destroy');
        Route::post('/cbt/paket/{paket}/angket/skala-global', [\App\Http\Controllers\Admin\Cbt\SoalAngketController::class, 'updateSkalaGlobal'])->name('cbt.soal.angket.skala-global');

        // ---------- Manajemen Soal (Checklist) ----------
        Route::post('/cbt/paket/{paket}/soal/checklist', [\App\Http\Controllers\Admin\Cbt\SoalChecklistController::class, 'store'])->name('cbt.soal.checklist.store');
        Route::patch('/cbt/soal/checklist/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalChecklistController::class, 'update'])->name('cbt.soal.checklist.update');
        Route::delete('/cbt/soal/checklist/{soal}', [\App\Http\Controllers\Admin\Cbt\SoalChecklistController::class, 'destroy'])->name('cbt.soal.checklist.destroy');

        // ---------- Live Monitor Ujian CBT (Menggunakan MonitorUjianController) ----------
        Route::get('/cbt/monitor', [\App\Http\Controllers\Admin\MonitorUjianController::class, 'index'])->name('cbt.monitor');
        Route::get('/cbt/monitor/list-data', [\App\Http\Controllers\Admin\MonitorUjianController::class, 'listData'])->name('cbt.monitor.list-data');
        Route::post('/cbt/monitor/buka-massal', [\App\Http\Controllers\Admin\MonitorUjianController::class, 'bukaMassal'])->name('cbt.monitor.buka-massal');
        Route::post('/cbt/monitor/buka-terpilih', [\App\Http\Controllers\Admin\MonitorUjianController::class, 'bukaTerpilih'])->name('cbt.monitor.buka-terpilih'); // <-- BARU
        Route::post('/cbt/monitor/buka-satuan/{pendaftaran}', [\App\Http\Controllers\Admin\MonitorUjianController::class, 'bukaSatuan'])->name('cbt.monitor.buka-satuan');
        Route::post('/cbt/monitor/{sesi}/paksa-selesai', [\App\Http\Controllers\Admin\MonitorUjianController::class, 'paksaSelesai'])->name('cbt.monitor.paksa-selesai');

        // ---------- Pengaturan Multi-Paket Per Gelombang ----------
        Route::post('/cbt/gelombang/{gelombang}/paket', [\App\Http\Controllers\Admin\Cbt\GelombangUjianPaketController::class, 'store'])->name('cbt.gelombang-paket.store');
        Route::delete('/cbt/gelombang-paket/{gelombangPaket}', [\App\Http\Controllers\Admin\Cbt\GelombangUjianPaketController::class, 'destroy'])->name('cbt.gelombang-paket.destroy');
        
        // ---------- Info Pembayaran ----------
        Route::get('/info-pembayaran', [\App\Http\Controllers\Admin\InfoPembayaranController::class, 'index'])->name('info-pembayaran.index');
        Route::get('/info-pembayaran/{gelombang}/edit', [\App\Http\Controllers\Admin\InfoPembayaranController::class, 'edit'])->name('info-pembayaran.edit');
        Route::patch('/info-pembayaran/{gelombang}', [\App\Http\Controllers\Admin\InfoPembayaranController::class, 'update'])->name('info-pembayaran.update');
    });

    // ============ STUDENT ============
    Route::middleware(['auth', 'student'])
        ->prefix('santri')
        ->name('student.')
        ->group(function () {
            Route::get('/dashboard', [\App\Http\Controllers\Student\DashboardController::class, 'index'])->name('dashboard');
            Route::get('/dashboard/card-ujian', [\App\Http\Controllers\Student\DashboardController::class, 'cardUjian'])->name('dashboard.card-ujian');
            Route::post('/dashboard/upload-foto', [\App\Http\Controllers\Student\DashboardController::class, 'uploadFoto'])->name('dashboard.upload-foto');

            // ── Form Pendaftaran ──
            Route::get('/pendaftaran', [\App\Http\Controllers\Student\PendaftaranStudentController::class, 'create'])->name('pendaftaran.create');
            Route::post('/pendaftaran', [\App\Http\Controllers\Student\PendaftaranStudentController::class, 'store'])->name('pendaftaran.store');

            // Pembayaran
            Route::get('/pembayaran', [\App\Http\Controllers\Student\PembayaranController::class, 'index'])->name('pembayaran.index');
            Route::post('/pembayaran/upload', [\App\Http\Controllers\Student\PembayaranController::class, 'uploadBukti'])->name('pembayaran.upload');

            // Kartu Ujian
            Route::get('/kartu', [\App\Http\Controllers\Student\KartuController::class, 'index'])->name('kartu.index');
            Route::get('/kartu/download', [\App\Http\Controllers\Student\KartuController::class, 'download'])->name('kartu.download');

            // ── Ujian CBT ──
            Route::prefix('ujian-cbt')->name('cbt.')->group(function () {
                Route::get('/', [CbtUjianController::class, 'lobby'])->name('lobby');
                Route::post('/mulai', [CbtUjianController::class, 'mulai'])->name('mulai');
                Route::get('/ruang/{sesi}', [CbtUjianController::class, 'ruang'])->name('ruang');
                Route::post('/simpan-jawaban', [CbtUjianController::class, 'simpanJawaban'])->name('simpan-jawaban');
                Route::post('/selesai', [CbtUjianController::class, 'selesai'])->name('selesai');
            });

            // ✅ BARU: Konfirmasi selesai ujian eksternal
            Route::post('/ujian-eksternal/selesai', [\App\Http\Controllers\Student\DashboardController::class, 'selesaiUjianEksternal'])
                ->name('ujian-eksternal.selesai');
        });

require __DIR__.'/auth.php';