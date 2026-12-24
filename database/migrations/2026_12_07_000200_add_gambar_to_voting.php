<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Gambar sampul voting dan gambar per pilihan jawaban (voting gambar). Path publik hasil PemrosesFoto::simpan(). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voting', function (Blueprint $table) {
            $table->string('gambar')->nullable()->after('deskripsi');
        });
        Schema::table('voting_opsi', function (Blueprint $table) {
            $table->string('gambar')->nullable()->after('label');
        });
    }

    public function down(): void
    {
        Schema::table('voting_opsi', fn (Blueprint $table) => $table->dropColumn('gambar'));
        Schema::table('voting', fn (Blueprint $table) => $table->dropColumn('gambar'));
    }
};
