<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_soals_angket', function (Blueprint $table) {
            $table->integer('bobot_nilai')->default(4)->after('pertanyaan');
        });
    }

    public function down(): void
    {
        Schema::table('ujian_soals_angket', function (Blueprint $table) {
            $table->dropColumn('bobot_nilai');
        });
    }
};