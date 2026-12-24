<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Services\LayananPembayaran;
use App\Services\PemrosesFoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class TagihanController extends Controller
{
    public function show(Pembayaran $pembayaran, LayananPembayaran $layanan): View
    {
        Gate::authorize('lihat-tagihan', $pembayaran);

        return view('saya.tagihan', [
            'pembayaran' => $pembayaran->load('pendaftaran.acara'),
            'instruksi' => $layanan->penyedia()->instruksi($pembayaran),
        ]);
    }

    public function bukti(Request $request, Pembayaran $pembayaran, PemrosesFoto $foto, LayananPembayaran $layanan): RedirectResponse
    {
        Gate::authorize('lihat-tagihan', $pembayaran);
        $request->validate(['bukti' => ['required', ...PemrosesFoto::aturan()]], ['bukti.required' => 'Pilih foto/screenshot bukti transfer.']);
        if (! $pembayaran->masihBisaDibayar()) {
            return back()->withErrors(['bukti' => 'Tagihan ini sudah tidak menunggu pembayaran.']);
        }
        try {
            $berkas = $foto->simpanBukti($request->file('bukti'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['bukti' => $e->getMessage()]);
        }
        $layanan->hapusBukti($pembayaran);
        $pembayaran->update(['bukti_berkas' => $berkas, 'bukti_diunggah_at' => now(), 'catatan' => null]);

        return back()->with('status', 'Bukti terkirim. Admin akan mencocokkan dengan mutasi rekening, biasanya dalam 1×24 jam.');
    }

    public function kuitansi(Pembayaran $pembayaran): View
    {
        Gate::authorize('lihat-tagihan', $pembayaran);
        abort_unless(in_array($pembayaran->status, [Pembayaran::LUNAS, Pembayaran::MINTA_REFUND, Pembayaran::DIKEMBALIKAN], true), 404);

        return view('saya.kuitansi', ['pembayaran' => $pembayaran->load('pendaftaran.acara', 'user')]);
    }
}
