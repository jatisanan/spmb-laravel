<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ujian_soals_checklist')) {
            Schema::create('ujian_soals_checklist', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_paket_id')->constrained('ujian_pakets')->cascadeOnDelete();
                $table->text('pertanyaan');
                $table->string('gambar')->nullable();
                $table->json('items_json');
                $table->integer('urutan')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian_soals_checklist');
    }
};