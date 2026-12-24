<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto kegiatan (dokumentasi) per acara, diunggah pengurus dan tampil publik di halaman acara.
 * Dihapus permanen (bukan soft delete): peserta yang keberatan fotonya tampil harus benar-benar hilang, termasuk berkasnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foto_acara', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acara_id')->constrained('acara')->cascadeOnDelete();
            $table->string('path', 80);
            $table->string('mini', 80);
            $table->unsignedSmallInteger('lebar');
            $table->unsignedSmallInteger('tinggi');
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_acara');
    }
};
