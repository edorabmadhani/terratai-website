<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Anggota komunitas. Login hanya Google, jadi tidak ada kolom sandi.
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('google_id')->nullable()->unique();
            $table->string('email')->unique();
            $table->string('nama');
            $table->string('nama_sertifikat')->nullable();
            $table->string('foto_url', 500)->nullable();
            $table->string('username', 40)->nullable()->unique();
            $table->string('peran', 20)->default('anggota')->index();

            // Jawaban survei (langkah 1: data diri). WA & usia hanya untuk pengurus ke atas.
            $table->string('wa', 20)->nullable();
            $table->string('instagram', 40)->nullable();
            $table->string('domisili', 60)->nullable()->index();
            $table->string('rentang_usia', 20)->nullable();
            // Wajib untuk anggota di bawah 18 tahun (UU PDP: data anak perlu persetujuan orang tua/wali)
            $table->string('nama_wali', 100)->nullable();
            $table->timestamp('setuju_wali_at')->nullable();
            $table->string('profesi', 60)->nullable();
            $table->text('bio')->nullable();

            // Langkah 2 (minat per kategori ada di tabel minat_anggota)
            $table->json('tools')->nullable();
            $table->text('topik_lain')->nullable();
            $table->text('harapan')->nullable();

            // Langkah 3: preferensi meetup & keterlibatan
            $table->string('format_meetup', 20)->nullable();
            $table->json('hari')->nullable();
            $table->json('waktu')->nullable();
            $table->string('bersedia_pemateri', 20)->nullable();
            $table->string('topik_pemateri')->nullable();
            $table->string('bersedia_pengurus', 20)->nullable();

            // Privasi & status
            $table->boolean('tampil_di_direktori')->default(false);
            $table->boolean('tampil_instagram')->default(false);
            $table->timestamp('profil_lengkap_at')->nullable()->index();
            $table->timestamp('setuju_privasi_at')->nullable();
            $table->string('versi_privasi', 20)->nullable();
            $table->timestamp('diblokir_at')->nullable();
            $table->timestamp('terakhir_masuk_at')->nullable();

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions');
    }
};
