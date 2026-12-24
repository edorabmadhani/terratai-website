<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Padanan indeks unik parsial `pembayaran_kode_unik_menunggu` (SQLite/PostgreSQL, migrasi 2026_11_18_000600)
 * untuk MySQL/MariaDB yang tidak punya indeks parsial: kolom turunan berisi kode_unik hanya saat status
 * 'menunggu' (selain itu NULL, dan NULL boleh kembar di indeks unik), lalu indeks unik (harga, kolom itu).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->unsignedSmallInteger('kode_unik_menunggu')->nullable()
                ->storedAs("case when status = 'menunggu' then kode_unik end");
            $table->unique(['harga', 'kode_unik_menunggu'], 'pembayaran_kode_unik_menunggu');
        });
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropUnique('pembayaran_kode_unik_menunggu');
            $table->dropColumn('kode_unik_menunggu');
        });
    }
};
