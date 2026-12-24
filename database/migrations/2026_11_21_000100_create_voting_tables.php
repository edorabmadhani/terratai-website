<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Voting anggota. Jumlah suara disimpan sebagai penghitung di voting_opsi. voting_pemilih = siapa sudah memilih.
 * voting_suara (siapa memilih apa) HANYA diisi untuk voting yang tidak rahasia; voting rahasia tidak menyimpannya sama sekali.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voting', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 140)->unique();
            $table->string('judul', 140);
            $table->text('deskripsi')->nullable();
            $table->string('jenis', 10)->default('satu');
            $table->unsignedTinyInteger('maks_pilihan')->nullable();
            $table->boolean('rahasia')->default(false);
            $table->string('tampil_hasil', 20)->default('setelah_memilih');
            $table->string('status', 10)->default('draf')->index();
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable()->index();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('voting_opsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voting_id')->constrained('voting')->cascadeOnDelete();
            $table->string('label', 100);
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->unsignedInteger('jumlah')->default(0);
            $table->timestamps();
        });

        Schema::create('voting_pemilih', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voting_id')->constrained('voting')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['voting_id', 'user_id']);
        });

        Schema::create('voting_suara', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voting_id')->constrained('voting')->cascadeOnDelete();
            $table->foreignId('opsi_id')->constrained('voting_opsi')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['opsi_id', 'user_id']);
            $table->index(['voting_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voting_suara');
        Schema::dropIfExists('voting_pemilih');
        Schema::dropIfExists('voting_opsi');
        Schema::dropIfExists('voting');
    }
};
