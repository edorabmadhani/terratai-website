<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GatewayPwtAiTidakTersedia;
use App\Http\Controllers\Controller;
use App\Services\GatewayPwtAi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/ai/kunci: kunci gateway pribadi anggota untuk extension PWT AI. */
class KunciPwtAiController extends Controller
{
    public function __invoke(Request $request, GatewayPwtAi $gateway): JsonResponse
    {
        try {
            $kunci = $gateway->kunciUntuk($request->user());
        } catch (GatewayPwtAiTidakTersedia $e) {
            report($e);

            return response()->json(['ok' => false, 'galat' => ['kode' => 'gateway_tidak_tersedia', 'pesan' => 'Layanan AI sedang tidak bisa dihubungi. Coba lagi beberapa menit lagi.']], 503);
        }

        return response()->json(['ok' => true, 'data' => ['kunci' => $kunci, 'base_url' => config('services.pwt_ai.url').'/v1']]);
    }
}
