<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_soals_angket', function (Blueprint $table) {
            $table->string('sifat')->default('positif')->after('bobot_nilai'); // 'positif' atau 'negatif'
        });
    }

    public function down(): void
    {
        Schema::table('ujian_soals_angket', function (Blueprint $table) {
            $table->dropColumn('sifat');
        });
    }
};