<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use App\Models\PendaftaranAcara;
use App\Services\LayananPendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PendaftaranController extends Controller
{
    public function daftar(Request $request, string $slug, LayananPendaftaran $layanan): RedirectResponse
    {
        $acara = Acara::query()->tampil()->where('slug', $slug)->firstOrFail();
        try {
            $p = $layanan->daftar($acara, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['daftar' => $e->getMessage()]);
        }

        return match ($p->status) {
            PendaftaranAcara::MENUNGGU_BAYAR => redirect()->route('saya.tagihan', $p->pembayaran)->with('status', 'Kursimu ditahan. Selesaikan pembayaran sebelum batas waktu.'),
            PendaftaranAcara::DAFTAR_TUNGGU => redirect()->to($acara->url())->with('status', 'Kuota penuh. Kamu masuk daftar tunggu dan akan dikabari lewat email.'),
            default => redirect()->to($acara->url())->with('status', 'Kamu terdaftar! Sampai ketemu di acara.'),
        };
    }

    public function batal(Request $request, string $slug, LayananPendaftaran $layanan): RedirectResponse
    {
        $acara = Acara::query()->tampil()->where('slug', $slug)->firstOrFail();
        $p = PendaftaranAcara::where('acara_id', $acara->id)->where('user_id', $request->user()->id)->firstOrFail();
        try {
            $refund = $layanan->batal($p);
        } catch (RuntimeException $e) {
            return back()->withErrors(['daftar' => $e->getMessage()]);
        }

        return redirect()->to($acara->url())->with('status', $refund
            ? 'Pendaftaran dibatalkan. Pembayaranmu masuk antrean refund, pengurus akan menghubungimu.'
            : 'Pendaftaran dibatalkan.');
    }
}
