<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengajuan sekaligus daftar chapter: baris berstatus "disetujui" = chapter resmi yang tampil publik
        Schema::create('chapter', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kode_wilayah', 5)->index();
            $table->unsignedSmallInteger('jumlah_peminat');
            $table->text('alasan');
            $table->text('rencana');
            $table->string('status', 15)->default('diajukan')->index();
            $table->string('pesan', 500)->nullable();
            $table->foreignId('ditangani_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapter');
    }
};
