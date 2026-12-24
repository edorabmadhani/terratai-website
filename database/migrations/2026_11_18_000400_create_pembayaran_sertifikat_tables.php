<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_acara_id')->constrained('pendaftaran_acara')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('harga');
            $table->unsignedSmallInteger('kode_unik');
            $table->unsignedInteger('total');
            $table->string('metode', 20);
            $table->string('status', 20)->index();
            // Di luar folder publik (storage/app/private/bukti). Hanya admin yang bisa membuka.
            $table->string('bukti_berkas')->nullable();
            $table->timestamp('bukti_diunggah_at')->nullable();
            $table->string('referensi_penyedia')->nullable();
            $table->timestamp('batas_bayar_at')->index();
            $table->timestamp('dibayar_at')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikembalikan_at')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->index(['status', 'harga']);
        });

        Schema::create('sertifikat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acara_id')->constrained('acara')->cascadeOnDelete();
            // Kosong untuk pemateri dari luar komunitas
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pemateri_acara_id')->nullable()->constrained('pemateri_acara')->nullOnDelete();
            $table->string('peran', 10);
            $table->string('nomor', 40)->unique();
            $table->string('kode_verifikasi', 16)->unique();
            $table->string('nama_tercetak', 120);
            $table->timestamp('diterbitkan_at');
            $table->timestamp('dicabut_at')->nullable();
            $table->string('alasan_cabut')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikat');
        Schema::dropIfExists('pembayaran');
    }
};
