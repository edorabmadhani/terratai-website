<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Perpanjangan waktu unggah untuk satu peserta (keputusan panitia), selain tenggat lomba. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kiriman_lomba', function (Blueprint $table) {
            $table->timestamp('batas_khusus_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kiriman_lomba', function (Blueprint $table) {
            $table->dropColumn('batas_khusus_at');
        });
    }
};
