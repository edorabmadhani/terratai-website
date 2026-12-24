<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kegiatan tetap komunitas (halaman /program). Acara bertanggal boleh menjadi bagian satu program.
        Schema::create('program', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 110)->unique();
            $table->string('nama', 80);
            $table->string('ringkasan', 200);
            $table->string('untuk_siapa', 120);
            $table->string('bentuk', 120);
            $table->string('hasil', 120);
            $table->text('deskripsi')->nullable();
            $table->string('ikon', 40);
            $table->string('ajakan', 15)->default('acara');
            $table->string('status', 15)->default('draf')->index();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // SENGAJA tanpa foreign key: di SQLite itu membangun ulang tabel `acara`, dan penghapusan tabel lama
        // bisa ikut menghapus pendaftaran & sertifikat (cascade). Kolom dikosongkan ProgramController::destroy().
        Schema::table('acara', function (Blueprint $table) {
            $table->unsignedBigInteger('program_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('acara', function (Blueprint $table) {
            $table->dropIndex(['program_id']);
            $table->dropColumn('program_id');
        });
        Schema::dropIfExists('program');
    }
};
