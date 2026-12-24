<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Email yang dikirim pengurus dari panel/MCP (satu anggota, peserta acara, atau semua anggota) + kirim uji.
 * users.tolak_siaran_at: anggota berhenti menerima siaran ke semua anggota (email acara & pribadi tetap).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siaran_email', function (Blueprint $table) {
            $table->id();
            $table->string('sasaran', 10)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('acara_id')->nullable()->constrained('acara')->nullOnDelete();
            $table->string('status_peserta', 12)->nullable();
            $table->string('subjek', 120);
            $table->text('isi');
            $table->string('tautan', 300)->nullable();
            $table->string('label_tautan', 40)->nullable();
            $table->unsignedInteger('jumlah_penerima')->default(0);
            $table->foreignId('dikirim_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['sasaran', 'created_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('tolak_siaran_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('tolak_siaran_at'));
        Schema::dropIfExists('siaran_email');
    }
};
