<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris per kategori yang diminati (kategori "Tidak minat" tidak disimpan).
        Schema::create('minat_anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kategori', 40)->index();
            $table->string('level', 20);
            $table->boolean('prioritas')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minat_anggota');
    }
};
