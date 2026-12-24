<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artikel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('acara_id')->nullable()->constrained('acara')->nullOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('judul', 140);
            $table->string('ringkasan', 170);
            $table->text('isi');
            $table->string('kategori', 40)->nullable()->index();
            $table->string('foto_sampul')->nullable();
            $table->string('status', 10)->default('draf')->index();
            $table->timestamp('terbit_at')->nullable()->index();
            $table->text('catatan_moderasi')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('karya', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('judul', 120);
            $table->string('ringkasan', 200);
            $table->text('deskripsi')->nullable();
            $table->string('tautan', 300)->nullable();
            $table->string('kategori', 40)->nullable()->index();
            $table->string('foto')->nullable();
            $table->string('status', 10)->default('menunggu')->index();
            $table->text('catatan_moderasi')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('log_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 60)->index();
            $table->string('subjek_tipe', 60)->nullable();
            $table->unsignedBigInteger('subjek_id')->nullable();
            $table->json('data')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_audit');
        Schema::dropIfExists('karya');
        Schema::dropIfExists('artikel');
    }
};
