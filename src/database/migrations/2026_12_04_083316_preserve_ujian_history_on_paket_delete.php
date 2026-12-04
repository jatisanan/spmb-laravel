<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_sesis', function (Blueprint $table) {
            $table->string('judul_paket_snapshot')->nullable()->after('ujian_paket_id');
            $table->dropForeign(['ujian_paket_id']);
            $table->unsignedBigInteger('ujian_paket_id')->nullable()->change();
            $table->foreign('ujian_paket_id')
                ->references('id')
                ->on('ujian_pakets')
                ->nullOnDelete();
        });

        Schema::table('ujian_jawabans', function (Blueprint $table) {
            $table->json('snapshot_soal')->nullable()->after('ujian_soal_id');
            $table->dropForeign(['ujian_soal_id']);
            $table->unsignedBigInteger('ujian_soal_id')->nullable()->change();
            $table->foreign('ujian_soal_id')
                ->references('id')
                ->on('ujian_soals')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ujian_sesis', function (Blueprint $table) {
            $table->dropColumn('judul_paket_snapshot');
        });

        Schema::table('ujian_jawabans', function (Blueprint $table) {
            $table->dropColumn('snapshot_soal');
        });
    }
};