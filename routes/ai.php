<?php

use App\Http\Controllers\OAuthController;
use App\Mcp\Servers\PanelServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

// MCP panel pengurus (HTTP). Token pribadi dari /admin/token-api. Dokumentasi: docs/API-MCP.md
Mcp::web('/mcp', PanelServer::class)->middleware(['token.api', 'throttle:api-token']);

// OAuth 2.1 untuk konektor MCP (claude.ai). Tanpa sesi/CSRF: dipanggil langsung oleh server klien.
Route::get('/.well-known/oauth-protected-resource', [OAuthController::class, 'metadataSumber'])->name('oauth.metadata-sumber');
Route::get('/.well-known/oauth-protected-resource/mcp', [OAuthController::class, 'metadataSumber'])->name('oauth.metadata-sumber.mcp');
Route::get('/.well-known/oauth-authorization-server', [OAuthController::class, 'metadataServer'])->name('oauth.metadata-server');
Route::post('/oauth/register', [OAuthController::class, 'daftar'])->middleware('throttle:oauth-daftar')->name('oauth.register');
Route::post('/oauth/token', [OAuthController::class, 'token'])->middleware('throttle:oauth-token')->name('oauth.token');
