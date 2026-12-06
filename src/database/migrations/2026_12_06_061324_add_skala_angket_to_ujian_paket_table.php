<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_pakets', function (Blueprint $table) {
            // SQLite: jangan pakai ->after()
            $table->unsignedTinyInteger('skala_angket')->default(4);
        });
    }

    public function down(): void
    {
        Schema::table('ujian_pakets', function (Blueprint $table) {
            $table->dropColumn('skala_angket');
        });
    }
};