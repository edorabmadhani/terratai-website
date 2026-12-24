<?php

use App\Http\Controllers\Api\KunciPwtAiController;
use App\Http\Controllers\Api\PanelController;
use Illuminate\Support\Facades\Route;

// API panel pengurus (token pribadi dari /admin/token-api). Dokumentasi: docs/API-MCP.md
Route::prefix('v1')->middleware(['token.api', 'throttle:api-token'])->group(function () {
    Route::get('/', [PanelController::class, 'katalog'])->name('api.katalog');
    Route::match(['get', 'post'], '/{aksi}', [PanelController::class, 'jalankan'])->where('aksi', '[a-z_]{3,40}')->name('api.aksi');
});

// Extension PWT AI (token OAuth scope "ai"): kunci gateway pribadi anggota
Route::get('/ai/kunci', KunciPwtAiController::class)->middleware(['token.ai', 'throttle:pwt-ai-kunci'])->name('api.ai.kunci');
