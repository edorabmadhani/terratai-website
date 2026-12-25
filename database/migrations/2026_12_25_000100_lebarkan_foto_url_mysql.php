<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alamat foto profil Google bisa lebih dari 1.000 karakter. SQLite mengabaikan batas varchar(500), MySQL/MariaDB
 * menolaknya (anggota itu gagal login). Hanya untuk MySQL/MariaDB: di SQLite, mengubah kolom berarti membangun
 * ulang tabel `users`, yang bisa ikut menghapus baris anaknya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        Schema::table('users', fn (Blueprint $table) => $table->text('foto_url')->nullable()->change());
    }

    /** Sengaja kosong: mengembalikan ke varchar(500) akan gagal pada alamat yang sudah panjang. */
    public function down(): void {}
};
