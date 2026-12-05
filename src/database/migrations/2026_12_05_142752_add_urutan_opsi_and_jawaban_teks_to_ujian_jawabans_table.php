<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_jawabans', function (Blueprint $table) {
            if (! Schema::hasColumn('ujian_jawabans', 'urutan_opsi')) {
                $table->json('urutan_opsi')->nullable()->after('nomor_urut');
            }
            if (! Schema::hasColumn('ujian_jawabans', 'jawaban_teks')) {
                $table->text('jawaban_teks')->nullable()->after('jawaban_dipilih');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ujian_jawabans', function (Blueprint $table) {
            if (Schema::hasColumn('ujian_jawabans', 'urutan_opsi')) {
                $table->dropColumn('urutan_opsi');
            }
            if (Schema::hasColumn('ujian_jawabans', 'jawaban_teks')) {
                $table->dropColumn('jawaban_teks');
            }
        });
    }
};