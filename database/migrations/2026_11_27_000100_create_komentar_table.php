<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Komentar anggota di karya, tulisan blog, dan acara (tempat berbagi).
 * `tipe` + `objek_id` menunjuk objeknya (lihat App\Models\Komentar::TIPE). Dihapus permanen:
 * komentar yang dihapus penulis/pengurus atau milik akun yang dihapus harus benar-benar hilang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komentar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipe', 20);
            $table->unsignedBigInteger('objek_id');
            $table->text('isi');
            $table->timestamps();
            $table->index(['tipe', 'objek_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komentar');
    }
};
