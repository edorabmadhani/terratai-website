<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pagar integritas di level database (bukan hanya di kode):
 * - satu sertifikat per orang per peran per acara (klik ganda "Terbitkan" tidak membuat duplikat)
 * - kode unik tidak kembar di antara tagihan yang masih menunggu dengan harga sama
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikat', function (Blueprint $table) {
            // user_id/pemateri_acara_id NULL boleh berulang (pemateri luar), selain itu unik
            $table->unique(['acara_id', 'peran', 'user_id']);
            $table->unique(['acara_id', 'pemateri_acara_id']);
        });

        // Indeks unik parsial: didukung SQLite & PostgreSQL. MySQL/MariaDB: lihat migrasi 2026_11_22_000100 (kolom turunan).
        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement("CREATE UNIQUE INDEX pembayaran_kode_unik_menunggu ON pembayaran (harga, kode_unik) WHERE status = 'menunggu'");
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement('DROP INDEX IF EXISTS pembayaran_kode_unik_menunggu');
        }
        Schema::table('sertifikat', function (Blueprint $table) {
            $table->dropUnique(['acara_id', 'peran', 'user_id']);
            $table->dropUnique(['acara_id', 'pemateri_acara_id']);
        });
    }
};
