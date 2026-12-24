<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OAuth 2.1 ringan untuk konektor MCP (claude.ai dkk.): klien terdaftar otomatis (DCR), kode otorisasi sekali pakai
 * dengan PKCE, dan token akses = baris token_api biasa (bisa dicabut dari panel) dengan refresh token berotasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oauth_klien', function (Blueprint $table) {
            $table->id();
            $table->string('client_id', 64)->unique();
            $table->char('secret_hash', 64)->nullable();
            $table->string('nama', 100);
            $table->json('redirect_uris');
            $table->timestamps();
        });

        Schema::create('oauth_kode', function (Blueprint $table) {
            $table->id();
            $table->char('hash', 64)->unique();
            $table->foreignId('klien_id')->constrained('oauth_klien')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('redirect_uri', 500);
            $table->string('code_challenge', 128);
            $table->json('izin');
            $table->unsignedSmallInteger('hari');
            $table->foreignId('token_id')->nullable()->constrained('token_api')->nullOnDelete();
            $table->timestamp('kedaluwarsa_at');
            $table->timestamp('dipakai_at')->nullable();
            $table->timestamps();
        });

        Schema::table('token_api', function (Blueprint $table) {
            $table->foreignId('klien_id')->nullable()->after('user_id')->constrained('oauth_klien')->nullOnDelete();
            $table->char('refresh_hash', 64)->nullable()->unique()->after('hash');
            $table->timestamp('refresh_kedaluwarsa_at')->nullable()->after('kedaluwarsa_at');
        });
    }

    public function down(): void
    {
        Schema::table('token_api', function (Blueprint $table) {
            $table->dropConstrainedForeignId('klien_id');
            $table->dropUnique(['refresh_hash']);
            $table->dropColumn(['refresh_hash', 'refresh_kedaluwarsa_at']);
        });
        Schema::dropIfExists('oauth_kode');
        Schema::dropIfExists('oauth_klien');
    }
};
