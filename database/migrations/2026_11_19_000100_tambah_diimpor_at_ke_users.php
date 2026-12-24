<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Akun yang disiapkan dari jawaban Google Form: profil terisi, tapi belum dikonfirmasi pemiliknya
        // (persetujuan privasi & tampil di direktori diberikan sendiri saat login pertama).
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('diimpor_at')->nullable()->after('terakhir_masuk_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('diimpor_at');
        });
    }
};
