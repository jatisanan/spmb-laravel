<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCbtMultiTipeDanSesiTables extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom penanda tipe / kategori di tabel paket ujian jika belum ada
        if (!Schema::hasColumn('ujian_pakets', 'kategori_ujian')) {
            Schema::table('ujian_pakets', function (Blueprint $table) {
                $table->string('kategori_ujian')->default('pilihan_ganda')->after('judul');
            });
        }

        // 2. Tabel untuk Pilihan Ganda Kompleks (Multi-Opsi Benar)
        if (!Schema::hasTable('ujian_soals_pg_kompleks')) {
            Schema::create('ujian_soals_pg_kompleks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_paket_id')->constrained('ujian_pakets')->cascadeOnDelete();
                $table->text('pertanyaan');
                $table->string('gambar')->nullable();
                $table->text('opsi_json');
                $table->json('kunci_jawaban');
                $table->integer('bobot_nilai')->default(1);
                $table->integer('urutan')->default(1);
                $table->timestamps();
            });
        }

        // 3. Tabel untuk Benar / Salah
        if (!Schema::hasTable('ujian_soals_benar_salah')) {
            Schema::create('ujian_soals_benar_salah', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_paket_id')->constrained('ujian_pakets')->cascadeOnDelete();
                $table->text('pernyataan');
                $table->string('gambar')->nullable();
                $table->enum('kunci_jawaban', ['BENAR', 'SALAH']);
                $table->integer('bobot_nilai')->default(1);
                $table->integer('urutan')->default(1);
                $table->timestamps();
            });
        }

        // 4. Tabel untuk Angket / Kuesioner (Skala Sikap)
        if (!Schema::hasTable('ujian_soals_angket')) {
            Schema::create('ujian_soals_angket', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_paket_id')->constrained('ujian_pakets')->cascadeOnDelete();
                $table->text('pertanyaan');
                $table->string('skala_tipe')->default('likert_5');
                $table->integer('urutan')->default(1);
                $table->timestamps();
            });
        }

        // 5. Tabel Relasi Multi-Paket Bertahap per Jenjang/Gelombang
        if (!Schema::hasTable('gelombang_ujian_pakets')) {
            Schema::create('gelombang_ujian_pakets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('gelombang_id')->constrained('gelombangs')->cascadeOnDelete();
                $table->foreignId('ujian_paket_id')->constrained('ujian_pakets')->cascadeOnDelete();
                $table->integer('tahap_ke')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gelombang_ujian_pakets');
        Schema::dropIfExists('ujian_soals_angket');
        Schema::dropIfExists('ujian_soals_benar_salah');
        Schema::dropIfExists('ujian_soals_pg_kompleks');

        if (Schema::hasColumn('ujian_pakets', 'kategori_ujian')) {
            Schema::table('ujian_pakets', function (Blueprint $table) {
                $table->dropColumn('kategori_ujian');
            });
        }
    }
};