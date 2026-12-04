<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            // Ubah ke string agar mendukung 4 tahap di SQLite maupun MySQL tanpa kendala constraint ENUM
            $table->string('status_ujian', 50)
                  ->default('Belum Dijadwalkan')
                  ->change();

            $table->string('metode_ujian', 30)
                  ->default('link_eksternal')
                  ->after('status_ujian');

            $table->string('link_ujian', 500)
                  ->nullable()
                  ->after('tanggal_ujian');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropColumn(['metode_ujian', 'link_ujian']);
        });
    }
};