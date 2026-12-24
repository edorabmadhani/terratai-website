<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kunci gateway PWT AI per anggota (hanya ID di Token Manager, kuncinya tidak disimpan) + klien OAuth extension. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kunci_pwt_ai', function (Blueprint $table) {
            $table->id();
            // Satu baris per anggota. Akun dihapus → user_id null, baris tetap ada sampai kuncinya dicabut.
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('atm_key_id')->unique();
            $table->timestamp('dicabut_at')->nullable();
            $table->timestamps();
        });

        DB::table('oauth_klien')->insert([
            'client_id' => 'pwt-ai-extension',
            'secret_hash' => null,
            'nama' => 'PWT AI',
            'redirect_uris' => json_encode([
                'vscode://pwt-ai.pwt-ai/auth-callback',
                'vscode-insiders://pwt-ai.pwt-ai/auth-callback',
                'antigravity://pwt-ai.pwt-ai/auth-callback',
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('oauth_klien')->where('client_id', 'pwt-ai-extension')->delete();
        Schema::dropIfExists('kunci_pwt_ai');
    }
};
