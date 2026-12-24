<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengajuan kerja sama dari kampus, sekolah, UMKM, instansi, penyedia tempat (form publik /kemitraan)
        Schema::create('permintaan_kemitraan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('lembaga', 150);
            $table->string('jenis_lembaga', 40);
            $table->string('email', 150);
            $table->string('wa', 20)->nullable();
            $table->json('kebutuhan');
            $table->text('pesan');
            $table->string('status', 15)->default('baru')->index();
            $table->text('catatan_internal')->nullable();
            $table->foreignId('ditangani_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_kemitraan');
    }
};
