<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hasil pemeriksaan otomatis karya/tulisan (aturan pasti, rantai tautan, Safe Browsing, AI). Satu baris per pemeriksaan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moderasi_otomatis', function (Blueprint $table) {
            $table->id();
            $table->string('subjek_tipe', 20);
            $table->unsignedBigInteger('subjek_id');
            $table->string('hasil', 10); // lolos | tahan | tolak
            $table->string('mode', 10);
            $table->string('ringkasan', 300);
            $table->json('rincian');
            $table->boolean('pakai_ai')->default(false);
            $table->timestamp('created_at')->index();
            $table->index(['subjek_tipe', 'subjek_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderasi_otomatis');
    }
};
