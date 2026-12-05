<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ujian_soal_uraians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_paket_id')->constrained('ujian_pakets')->cascadeOnDelete();
            $table->text('pertanyaan');
            $table->text('pedoman_penskoran')->nullable(); // Opsional untuk panduan koreksi admin
            $table->integer('bobot')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian_soal_uraians');
    }
};