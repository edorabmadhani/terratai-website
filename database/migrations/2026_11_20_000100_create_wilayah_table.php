<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data referensi wilayah: provinsi (11), kabupaten/kota (11.01), kecamatan (11.01.01), kode sesuai Kepmendagri 2025.
 * Sumber: database/data/wilayah.json (diolah dari cahyadsn/wilayah, lisensi MIT). Data rujukan statis, tanpa timestamp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayah', function (Blueprint $table) {
            $table->string('kode', 8)->primary();
            $table->string('nama', 100);
            $table->string('induk', 5)->nullable()->index();
        });

        $data = json_decode((string) file_get_contents(database_path('data/wilayah.json')), true, flags: JSON_THROW_ON_ERROR);
        $baris = [];
        foreach (['provinsi' => null, 'kabupaten' => 2, 'kecamatan' => 5] as $tingkat => $panjangInduk) {
            foreach ($data[$tingkat] as $kode => $nama) {
                $kode = (string) $kode;
                $baris[] = ['kode' => $kode, 'nama' => $nama, 'induk' => $panjangInduk ? substr($kode, 0, $panjangInduk) : null];
            }
        }
        foreach (array_chunk($baris, 500) as $potongan) {
            DB::table('wilayah')->insert($potongan);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayah');
    }
};
