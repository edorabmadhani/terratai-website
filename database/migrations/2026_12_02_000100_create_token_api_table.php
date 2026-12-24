<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Token API/MCP pribadi pengurus. Hanya hash SHA-256 yang disimpan; teks token ditampilkan sekali saat dibuat.
 * Hak token = irisan izin yang dicentang (kolom izin) dan Gate pemiliknya saat ini (dicek ulang setiap permintaan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_api', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama', 60);
            $table->char('hash', 64)->unique();
            $table->string('awalan', 16);
            $table->json('izin');
            $table->timestamp('kedaluwarsa_at')->nullable();
            $table->timestamp('terakhir_dipakai_at')->nullable();
            $table->string('terakhir_ip', 45)->nullable();
            $table->timestamp('dicabut_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_api');
    }
};
