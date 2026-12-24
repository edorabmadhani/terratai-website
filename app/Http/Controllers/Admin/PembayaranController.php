<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Services\LayananPembayaran;
use App\Support\Audit;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranController extends Controller
{
    public const TAB = [
        'verifikasi' => 'Perlu verifikasi',
        'menunggu' => 'Belum ada bukti',
        'refund' => 'Antrean refund',
        'lunas' => 'Lunas',
        'selesai' => 'Kedaluwarsa & dikembalikan',
    ];

    public function index(Request $request): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TAB) ? $request->query('tab') : 'verifikasi';
        $q = Pembayaran::with(['pendaftaran.acara', 'verifikator', 'user' => fn ($u) => $u->withTrashed()]);
        $q = match ($tab) {
            'menunggu' => $q->where('status', Pembayaran::MENUNGGU)->whereNull('bukti_berkas')->orderBy('batas_bayar_at'),
            'refund' => $q->where('status', Pembayaran::MINTA_REFUND)->oldest('updated_at'),
            'lunas' => $q->where('status', Pembayaran::LUNAS)->latest('dibayar_at'),
            'selesai' => $q->whereIn('status', [Pembayaran::KEDALUWARSA, Pembayaran::DIKEMBALIKAN, Pembayaran::DITOLAK])->latest('updated_at'),
            default => $q->where('status', Pembayaran::MENUNGGU)->whereNotNull('bukti_berkas')->oldest('bukti_diunggah_at'),
        };
        $cari = trim((string) $request->query('cari'));
        if ($cari !== '') {
            $angka = (int) preg_replace('/\D/', '', $cari);
            $q->where(fn ($w) => $w->where('total', $angka)->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%")));
        }

        return view('admin.pembayaran.index', [
            'daftar' => $q->paginate(30)->withQueryString(),
            'tab' => $tab,
            'cari' => $cari,
            'jumlah' => [
                'verifikasi' => Pembayaran::where('status', Pembayaran::MENUNGGU)->whereNotNull('bukti_berkas')->count(),
                'refund' => Pembayaran::where('status', Pembayaran::MINTA_REFUND)->count(),
            ],
        ]);
    }

    /** Bukti transfer dibuka lewat rute ini saja (berkas di luar folder publik). */
    public function bukti(Pembayaran $pembayaran): Response
    {
        abort_unless($pembayaran->bukti_berkas && Storage::disk('local')->exists($pembayaran->bukti_berkas), 404);

        return Storage::disk('local')->response($pembayaran->bukti_berkas, null, ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function lunas(Request $request, Pembayaran $pembayaran, LayananPembayaran $layanan): RedirectResponse
    {
        try {
            $layanan->tandaiLunas($pembayaran, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['pembayaran' => $e->getMessage()]);
        }

        return back()->with('status', $layanan->terakhirRefund($pembayaran)
            ? "Dana {$pembayaran->totalLabel()} dicatat diterima, tetapi kursi tidak bisa diberikan ({$pembayaran->fresh()->catatan}). Tagihan masuk antrean refund."
            : "Tagihan {$pembayaran->nomor()} ditandai lunas. Peserta dikabari.");
    }

    public function tolak(Request $request, Pembayaran $pembayaran, LayananPembayaran $layanan): RedirectResponse
    {
        $alasan = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:200']])['alasan'];
        try {
            $layanan->tolakBukti($pembayaran, $alasan);
        } catch (RuntimeException $e) {
            return back()->withErrors(['pembayaran' => $e->getMessage()]);
        }

        return back()->with('status', 'Bukti ditolak. Peserta diminta mengunggah ulang.');
    }

    public function dikembalikan(Request $request, Pembayaran $pembayaran, LayananPembayaran $layanan): RedirectResponse
    {
        $catatan = $request->validate(['catatan' => ['nullable', 'string', 'max:200']])['catatan'] ?? null;
        try {
            $layanan->tandaiDikembalikan($pembayaran, $catatan);
        } catch (RuntimeException $e) {
            return back()->withErrors(['pembayaran' => $e->getMessage()]);
        }

        return back()->with('status', 'Refund dicatat.');
    }

    public function ekspor(): StreamedResponse
    {
        Audit::catat('ekspor.pembayaran');
        $baris = Pembayaran::with(['pendaftaran.acara', 'user' => fn ($u) => $u->withTrashed()])->latest()->lazy(500)->map(fn ($p) => [
            $p->nomor(), $p->pendaftaran?->acara?->judul, $p->user?->nama, $p->user?->email, $p->harga, $p->kode_unik, $p->total,
            $p->statusLabel(), $p->created_at->format('Y-m-d H:i'), $p->dibayar_at?->format('Y-m-d H:i'), $p->dikembalikan_at?->format('Y-m-d H:i'),
        ]);

        return Csv::unduh('pembayaran-'.now()->format('Ymd').'.csv', ['Nomor', 'Acara', 'Nama', 'Email', 'Harga', 'Kode unik', 'Total', 'Status', 'Dibuat', 'Dibayar', 'Dikembalikan'], $baris);
    }
}
