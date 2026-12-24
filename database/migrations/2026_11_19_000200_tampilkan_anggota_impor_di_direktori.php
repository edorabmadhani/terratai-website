<?php

use App\Support\Statistik;
use App\Support\Survei;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan pengurus (18 Nov 2026): responden Google Form sudah tergabung di komunitas, jadi akun impor
 * yang belum dikonfirmasi ditampilkan di direktori. Di bawah 18 dan usia tak diketahui tetap tersembunyi.
 */
return new class extends Migration
{
    public function up(): void
    {
        $jumlah = DB::table('users')
            ->whereNotNull('diimpor_at')->whereNull('profil_lengkap_at')->whereNull('deleted_at')->whereNull('diblokir_at')
            ->whereNotNull('rentang_usia')->where('rentang_usia', '!=', Survei::DI_BAWAH_18)
            ->update(['tampil_di_direktori' => true, 'updated_at' => now()]);

        if ($jumlah > 0) {
            DB::table('log_audit')->insert([
                'aksi' => 'anggota.impor_tampil_direktori', 'data' => json_encode(['jumlah' => $jumlah]),
                'created_at' => now(),
            ]);
        }
        Statistik::lupakanCache();
    }

    public function down(): void
    {
        DB::table('users')->whereNotNull('diimpor_at')->whereNull('profil_lengkap_at')->update(['tampil_di_direktori' => false]);
        Statistik::lupakanCache();
    }
};
