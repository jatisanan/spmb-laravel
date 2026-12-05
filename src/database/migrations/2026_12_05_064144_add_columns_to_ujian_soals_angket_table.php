<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_soals_angket', function (Blueprint $table) {
            if (!Schema::hasColumn('ujian_soals_angket', 'gambar')) {
                $table->string('gambar')->nullable()->after('pertanyaan');
            }
            if (!Schema::hasColumn('ujian_soals_angket', 'bobot_nilai')) {
                $table->integer('bobot_nilai')->default(4)->after('gambar');
            }
            if (!Schema::hasColumn('ujian_soals_angket', 'sifat')) {
                $table->string('sifat')->default('positif')->after('bobot_nilai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ujian_soals_angket', function (Blueprint $table) {
            $table->dropColumn(['gambar', 'bobot_nilai', 'sifat']);
        });
    }
};