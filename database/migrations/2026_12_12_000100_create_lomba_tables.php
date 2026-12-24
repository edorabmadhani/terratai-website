<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lomba dengan pengumpulan karya tertutup (Sayembara Logo Terratai, acara #4).
 * Berkas karya disimpan privat di storage/app/private/lomba; juri menilai anonim lewat nomor acak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lomba', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acara_id')->constrained('acara')->cascadeOnDelete();
            $table->string('slug', 60)->unique();
            $table->string('judul', 160);
            $table->timestamp('tenggat_at');
            $table->json('kriteria')->nullable();
            $table->timestamp('juri_dibuka_at')->nullable();
            $table->timestamp('kurasi_dikunci_at')->nullable();
            $table->timestamp('pengumuman_at')->nullable();
            $table->foreignId('voting_id')->nullable()->constrained('voting')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('juri_lomba', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lomba_id')->constrained('lomba')->cascadeOnDelete();
            $table->string('email');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['lomba_id', 'email']);
        });

        Schema::create('kiriman_lomba', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lomba_id')->constrained('lomba')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor')->nullable();
            $table->text('filosofi')->nullable();
            $table->timestamp('lengkap_at')->nullable();
            $table->timestamp('tanda_terima_at')->nullable();
            $table->timestamp('finalis_at')->nullable();
            $table->unsignedTinyInteger('juara')->nullable();
            $table->string('gambar_publik')->nullable();
            $table->timestamps();
            $table->unique(['lomba_id', 'user_id']);
            $table->unique(['lomba_id', 'nomor']);
        });

        Schema::create('berkas_kiriman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kiriman_id')->constrained('kiriman_lomba')->cascadeOnDelete();
            $table->string('jenis', 12);
            $table->string('path');
            $table->string('pratinjau')->nullable();
            $table->string('nama_asli', 200);
            $table->string('mime', 80);
            $table->unsignedInteger('ukuran');
            $table->char('sha256', 64);
            $table->timestamps();
        });

        Schema::create('nilai_juri', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kiriman_id')->constrained('kiriman_lomba')->cascadeOnDelete();
            $table->foreignId('juri_id')->constrained('juri_lomba')->cascadeOnDelete();
            $table->json('skor');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->unique(['kiriman_id', 'juri_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_juri');
        Schema::dropIfExists('berkas_kiriman');
        Schema::dropIfExists('kiriman_lomba');
        Schema::dropIfExists('juri_lomba');
        Schema::dropIfExists('lomba');
    }
};
