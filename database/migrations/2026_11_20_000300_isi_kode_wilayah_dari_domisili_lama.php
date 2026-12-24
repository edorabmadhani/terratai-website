<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pindahkan pilihan domisili lama (Banyumas Raya) ke kode kabupaten. Kecamatan tidak bisa ditebak, jadi dibiarkan
 * kosong sampai pemiliknya memilih sendiri. "Lainnya" tetap tanpa kode. Kolom domisili tidak diubah.
 */
return new class extends Migration
{
    private const PETA = [
        'Purwokerto' => '33.02',
        'Banyumas (luar Purwokerto)' => '33.02',
        'Cilacap' => '33.01',
        'Purbalingga' => '33.03',
        'Banjarnegara' => '33.04',
        'Kebumen' => '33.05',
    ];

    public function up(): void
    {
        foreach (self::PETA as $domisili => $kode) {
            DB::table('users')->where('domisili', $domisili)->whereNull('kode_wilayah')->update(['kode_wilayah' => $kode]);
        }
    }

    public function down(): void
    {
        DB::table('users')->whereIn('kode_wilayah', array_unique(self::PETA))->update(['kode_wilayah' => null]);
    }
};
