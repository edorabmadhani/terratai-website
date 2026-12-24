<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acara', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('judul', 120);
            $table->string('ringkasan', 200);
            $table->text('deskripsi')->nullable();
            $table->dateTime('mulai_at')->index();
            $table->dateTime('selesai_at');
            $table->string('format', 10);
            $table->string('lokasi', 200)->nullable();
            $table->string('peta_url', 500)->nullable();
            $table->string('tautan_online', 500)->nullable();
            $table->unsignedInteger('kuota')->nullable();
            // Rupiah utuh. 0 = gratis.
            $table->unsignedInteger('harga')->default(0);
            $table->unsignedSmallInteger('batas_bayar_jam')->default(24);
            $table->dateTime('batas_refund_at')->nullable();
            $table->boolean('sertifikat_aktif')->default(false);
            $table->string('kategori', 40)->nullable()->index();
            $table->string('level', 20)->nullable();
            $table->string('foto')->nullable();
            $table->string('status', 10)->default('draf')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pemateri_acara', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acara_id')->constrained('acara')->cascadeOnDelete();
            // Kosong = pemateri dari luar komunitas
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama', 100);
            $table->string('topik', 160)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('pendaftaran_acara', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acara_id')->constrained('acara')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->index();
            $table->timestamp('hadir_at')->nullable();
            $table->timestamps();
            $table->unique(['acara_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_acara');
        Schema::dropIfExists('pemateri_acara');
        Schema::dropIfExists('acara');
    }
};
