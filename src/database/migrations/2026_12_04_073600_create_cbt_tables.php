<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master Paket Ujian (Dipisah per Jenjang: SMP / SMA)
        Schema::create('ujian_pakets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenjang_id')->constrained('jenjangs')->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('durasi_menit')->default(60);
            $table->boolean('acak_soal')->default(true);
            $table->boolean('acak_opsi')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // 2. Butir Bank Soal
        Schema::create('ujian_soals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_paket_id')->constrained('ujian_pakets')->cascadeOnDelete();
            $table->longText('pertanyaan');
            $table->string('gambar')->nullable();
            $table->text('opsi_a');
            $table->text('opsi_b');
            $table->text('opsi_c');
            $table->text('opsi_d');
            $table->text('opsi_e')->nullable(); // Khusus jenjang SMA (opsional untuk SMP)
            $table->string('kunci_jawaban', 5); // A, B, C, D, atau E
            $table->unsignedInteger('bobot_nilai')->default(1);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        // 3. Sesi Pengerjaan Ujian Santri
        Schema::create('ujian_sesis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('pendaftarans')->cascadeOnDelete();
            $table->foreignId('ujian_paket_id')->constrained('ujian_pakets')->cascadeOnDelete();
            $table->timestamp('waktu_mulai');
            $table->timestamp('waktu_selesai_seharusnya');
            $table->timestamp('waktu_submit')->nullable();
            $table->string('status', 30)->default('sedang_mengerjakan'); // sedang_mengerjakan, selesai, waktu_habis
            $table->unsignedInteger('jumlah_benar')->default(0);
            $table->unsignedInteger('jumlah_salah')->default(0);
            $table->unsignedInteger('jumlah_kosong')->default(0);
            $table->decimal('skor_akhir', 5, 2)->default(0);
            $table->timestamps();
        });

        // 4. Lembar Jawab Digital per Nomor Soal
        Schema::create('ujian_jawabans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_sesi_id')->constrained('ujian_sesis')->cascadeOnDelete();
            $table->foreignId('ujian_soal_id')->constrained('ujian_soals')->cascadeOnDelete();
            $table->unsignedInteger('nomor_urut')->default(1);
            $table->string('jawaban_dipilih', 5)->nullable();
            $table->boolean('ragu_ragu')->default(false);
            $table->boolean('is_benar')->nullable();
            $table->timestamps();
        });

        // 5. Tambahkan kolom pemilihan paket CBT pada tabel pendaftarans
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->foreignId('ujian_paket_id')
                  ->nullable()
                  ->after('metode_ujian')
                  ->constrained('ujian_pakets')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropForeign(['ujian_paket_id']);
            $table->dropColumn('ujian_paket_id');
        });

        Schema::dropIfExists('ujian_jawabans');
        Schema::dropIfExists('ujian_sesis');
        Schema::dropIfExists('ujian_soals');
        Schema::dropIfExists('ujian_pakets');
    }
};