<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_kepengurusan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 40);
            $table->date('mulai');
            $table->date('selesai');
            $table->timestamps();
        });

        Schema::create('jabatan_pengurus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_kepengurusan')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('jabatan', 30);
            $table->boolean('koordinator')->default(false);
            $table->string('status', 20)->default('diundang');
            $table->foreignId('diundang_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('kedaluwarsa_at')->nullable();
            $table->timestamp('diterima_at')->nullable();
            $table->timestamp('setuju_tampil_at')->nullable();
            $table->timestamp('berakhir_at')->nullable();
            $table->string('alasan_berakhir', 200)->nullable();
            $table->timestamps();
            $table->index(['periode_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jabatan_pengurus');
        Schema::dropIfExists('periode_kepengurusan');
    }
};
